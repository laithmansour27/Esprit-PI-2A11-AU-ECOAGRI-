<?php

function marketplace_require_publisher(MarketplaceController $controller, string $message): array
{
    $user = Auth::requireUser();
    if (!in_array($user['nom_role'], ['agriculteur', 'acheteur', 'administrateur'], true)) {
        $controller->flashRedirect('error', $message, '/module?key=marketplace');
    }
    Auth::csrf();
    return $user;
}

function marketplace_extract_product_payload(array $post, string $defaultPhone = ''): array
{
    $gouvernorat = trim((string)($post['gouvernorat'] ?? $post['localisation'] ?? 'Béja')) ?: 'Béja';
    $statutAnnonce = trim((string)($post['statut_annonce'] ?? 'publiee'));
    if (!in_array($statutAnnonce, array_keys(Product::listingStatuses()), true)) {
        $statutAnnonce = 'publiee';
    }
    $dispo = trim((string)($post['disponibilite'] ?? 'disponible'));
    if ($statutAnnonce === 'reservee') {
        $dispo = 'reserve';
    } elseif ($statutAnnonce === 'vendue') {
        $dispo = 'vendu';
    }

    return [
        'nom'                  => trim((string)($post['nom'] ?? '')),
        'id_categorie'         => !empty($post['id_categorie']) ? (int)$post['id_categorie'] : null,
        'id_sous_categorie'    => !empty($post['id_sous_categorie']) ? (int)$post['id_sous_categorie'] : null,
        'categorie'            => trim((string)($post['categorie'] ?? '')),
        'sous_categorie'       => trim((string)($post['sous_categorie'] ?? '')),
        'type_personnalise'    => trim((string)($post['type_personnalise'] ?? '')),
        'description'          => trim((string)($post['description'] ?? '')),
        'prix'                 => (float)($post['prix'] ?? 0),
        'mode_vente'           => trim((string)($post['mode_vente'] ?? 'prix_fixe')),
        'stock'                => (float)($post['stock'] ?? 0),
        'quantite_min'         => max(0.01, (float)($post['quantite_min'] ?? 1)),
        'unite'                => trim((string)($post['unite'] ?? 'kg')),
        'telephone'            => trim((string)($post['telephone'] ?? $defaultPhone)) ?: '+216 98 000 000',
        'localisation'         => $gouvernorat,
        'gouvernorat'          => $gouvernorat,
        'delegation'           => trim((string)($post['delegation'] ?? '')),
        'livraison_disponible' => !empty($post['livraison_disponible']),
        'retrait_sur_place'    => array_key_exists('retrait_sur_place', $post) ? !empty($post['retrait_sur_place']) : true,
        'modalites_livraison'  => trim((string)($post['modalites_livraison'] ?? '')),
        'disponibilite'        => $dispo,
        'statut_annonce'       => $statutAnnonce,
        'etat_produit'         => trim((string)($post['etat_produit'] ?? '')),
        'est_en_vedette'       => !empty($post['est_en_vedette']),
    ];
}

function marketplace_controller_add_product(MarketplaceController $controller): void
{
    $user = marketplace_require_publisher(
        $controller,
        'Seuls les utilisateurs autorisés peuvent publier des annonces sur la marketplace.'
    );
    $payload = marketplace_extract_product_payload($_POST, (string)($user['telephone'] ?? ''));

    try {
        $singleImg = $controller->handleImageUpload('photo', 'products', 'product');
        $multiImgs = $controller->handleMultiImageUpload('photos', 'products', 'product', 6);
        $uploadedImages = array_values(array_filter(array_unique(array_merge(
            $singleImg ? [$singleImg] : [],
            $multiImgs
        ))));
    } catch (InvalidArgumentException $e) {
        $_SESSION['old_product_form'] = $_POST;
        $controller->flashRedirect('error', $e->getMessage(), '/module?key=marketplace');
        return;
    }

    $validationErrors = Product::validate($payload);
    $attrValidation = Product::validateAttributes($payload['categorie'], (array)($_POST['attrs'] ?? []));
    $validationErrors = array_merge($validationErrors, $attrValidation['errors']);

    $isAuction = ($payload['mode_vente'] ?? '') === 'enchere';
    $auctionStartPrice = (float)($_POST['auction_start_price'] ?? $payload['prix']);
    $auctionMinStep = max(0.5, (float)($_POST['auction_min_step'] ?? 5));
    $auctionStartAt = trim((string)($_POST['auction_start_at'] ?? date('Y-m-d H:i:s')));
    $auctionEndAt = trim((string)($_POST['auction_end_at'] ?? date('Y-m-d H:i:s', strtotime('+3 days'))));

    if (!empty($validationErrors)) {
        Session::flash('error', reset($validationErrors));
        $_SESSION['old_product_form'] = $_POST;
    } elseif (strlen(preg_replace('/[^0-9]/', '', $payload['telephone'])) < 8) {
        Session::flash('error', 'Veuillez renseigner un numéro de téléphone de contact valide (au moins 8 chiffres).');
        $_SESSION['old_product_form'] = $_POST;
    } elseif ($isAuction && (strtotime($auctionStartAt) === false || strtotime($auctionEndAt) === false || strtotime($auctionEndAt) <= strtotime($auctionStartAt))) {
        Session::flash('error', 'La date de clôture de l’enchère doit être postérieure à la date de début.');
        $_SESSION['old_product_form'] = $_POST;
    } else {
        unset($_SESSION['old_product_form']);
        try {
            $newId = Product::create($payload + [
                'attributs'        => $attrValidation['clean'],
                'image'            => $uploadedImages[0] ?? null,
                'date_publication' => date('Y-m-d H:i:s'),
                'statut'           => 'valide',
                'id_agriculteur'   => $user['id_user'],
            ]);

            if (count($uploadedImages) > 1) {
                Product::addImages($newId, array_slice($uploadedImages, 1), false);
            }
            if ($isAuction) {
                Auction::createOrUpdateForProduct($newId, $auctionStartPrice > 0 ? $auctionStartPrice : $payload['prix'], $auctionMinStep, $auctionStartAt, $auctionEndAt);
            }

            $msgSuffix = ($payload['statut_annonce'] === 'brouillon')
                ? 'enregistré comme brouillon'
                : 'publié avec succès sur la plateforme ECOAGRI !';
            Session::flash('success', "Le produit « {$payload['nom']} » a été {$msgSuffix}");
        } catch (Throwable $e) {
            $_SESSION['old_product_form'] = $_POST;
            Session::flash('error', "Impossible d'enregistrer l'annonce dans la base de données.");
        }
    }

    redirect('/module?key=marketplace');
}

function marketplace_controller_edit_product_form(MarketplaceController $controller): void
{
    $user = Auth::requireUser();
    if (!in_array($user['nom_role'] ?? '', ['agriculteur', 'acheteur', 'administrateur'], true)) {
        $controller->flashRedirect('error', 'Accès non autorisé à la modification d’annonce.', '/dashboard');
    }

    $id = (int)($_GET['id'] ?? 0);
    $product = $id > 0 ? Product::find($id) : null;
    if (!$product) {
        http_response_code(404);
        (new HomeController())->notFound();
        return;
    }

    if (($user['nom_role'] ?? '') !== 'administrateur' && (int)($product['id_agriculteur'] ?? 0) !== (int)$user['id_user']) {
        $controller->flashRedirect('error', 'Vous ne pouvez modifier que vos propres annonces.', '/module?key=marketplace');
    }

    $categories = Product::categories();
    $curCat = (string)($product['categorie'] ?? 'Produits agricoles');
    $curFamily = Product::familyForCategory($curCat);
    $familySchemas = Product::familySchemas();

    $controller->render('dashboard/modules/marketplace_edit', [
        'title'           => 'Modifier l’annonce',
        'currentPage'     => 'marketplace',
        'user'            => $user,
        'modules'         => Module::available($user),
        'product'         => $product,
        'categories'      => $categories,
        'familySchemas'   => $familySchemas,
        'units'           => Product::units(),
        'regions'         => Product::regions(),
        'listingStatuses' => Product::listingStatuses(),
        'sellingModes'    => Product::sellingModes(),
        'conditions'      => Product::conditions(),
        'curCat'          => $curCat,
        'curSubCat'       => (string)($product['sous_categorie'] ?? ''),
        'curCustomType'   => (string)($product['type_personnalise'] ?? ''),
        'curAttrs'        => is_array($product['attributs'] ?? null) ? $product['attributs'] : [],
        'curFamily'       => $curFamily,
        'schema'          => $familySchemas[$curFamily] ?? [],
        'curSubOptions'   => $categories[$curCat]['subcategories'] ?? [],
    ], 'back');
}

function marketplace_controller_update_product(MarketplaceController $controller): void
{
    $user = marketplace_require_publisher(
        $controller,
        'Seuls les utilisateurs autorisés peuvent modifier des annonces.'
    );

    $id = (int)($_POST['id_produit'] ?? 0);
    if ($id <= 0) {
        $controller->flashRedirect('error', 'Identifiant de produit invalide.', '/module?key=marketplace');
    }

    $payload = marketplace_extract_product_payload($_POST);
    if (empty($_POST['statut_annonce'])) {
        $payload['statut_annonce'] = ($payload['disponibilite'] === 'vendu')
            ? 'vendue'
            : (($payload['disponibilite'] === 'reserve') ? 'reservee' : 'publiee');
    }

    try {
        $singleImg = $controller->handleImageUpload('photo', 'products', 'product');
        $multiImgs = $controller->handleMultiImageUpload('photos', 'products', 'product', 6);
        $uploadedImages = array_values(array_filter(array_unique(array_merge(
            $singleImg ? [$singleImg] : [],
            $multiImgs
        ))));
    } catch (InvalidArgumentException $e) {
        $controller->flashRedirect('error', $e->getMessage(), '/module?key=marketplace');
        return;
    }

    $validationErrors = Product::validate($payload);
    $attrValidation = Product::validateAttributes($payload['categorie'], (array)($_POST['attrs'] ?? []));
    $validationErrors = array_merge($validationErrors, $attrValidation['errors']);

    if (!empty($validationErrors)) {
        Session::flash('error', reset($validationErrors));
    } else {
        try {
            $success = Product::update($id, $payload + [
                'attributs' => $attrValidation['clean'],
                'image'     => $uploadedImages[0] ?? null,
            ], (int)$user['id_user'], $user['nom_role']);

            if ($success && count($uploadedImages) > 1) {
                Product::addImages($id, array_slice($uploadedImages, 1), false);
            }
            if ($success && ($payload['mode_vente'] ?? '') === 'enchere' && !empty($_POST['auction_end_at'])) {
                $auctionStartPrice = (float)($_POST['auction_start_price'] ?? $payload['prix']);
                $auctionMinStep = max(0.5, (float)($_POST['auction_min_step'] ?? 5));
                $auctionStartAt = trim((string)($_POST['auction_start_at'] ?? date('Y-m-d H:i:s')));
                $auctionEndAt = trim((string)$_POST['auction_end_at']);
                Auction::createOrUpdateForProduct($id, $auctionStartPrice > 0 ? $auctionStartPrice : $payload['prix'], $auctionMinStep, $auctionStartAt, $auctionEndAt);
            }

            Session::flash(
                $success ? 'success' : 'error',
                $success ? "L’annonce « {$payload['nom']} » a été modifiée avec succès sur la plateforme ECOAGRI !" : 'Impossible de modifier cette annonce.'
            );
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage() ?: 'Erreur lors de la mise à jour de cette annonce.');
        }
    }

    redirect('/module?key=marketplace');
}

function marketplace_controller_delete_product(MarketplaceController $controller): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    $idProduit = (int)($_POST['id_produit'] ?? 0);
    if ($idProduit > 0) {
        try {
            $ok = Product::delete($idProduit, (int)$user['id_user'], $user['nom_role']);
            Session::flash(
                $ok ? 'success' : 'error',
                $ok ? 'L’annonce a été retirée de la plateforme avec succès.' : 'Action non autorisée ou annonce introuvable.'
            );
        } catch (Throwable $e) {
            Session::flash('error', 'Impossible de supprimer cette annonce.');
        }
    }

    redirect('/module?key=marketplace');
}

function marketplace_controller_update_product_status(MarketplaceController $controller): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    $id = (int)($_POST['id_produit'] ?? 0);
    $status = trim((string)($_POST['disponibilite'] ?? 'disponible'));

    if ($id > 0) {
        try {
            $ok = Product::updateStatus($id, $status, (int)$user['id_user'], $user['nom_role']);
            $statusLabels = [
                'disponible' => 'Disponible immédiatement',
                'reserve'    => 'Réservé / En cours',
                'vendu'      => 'Vendu / Épuisé',
            ];
            $label = $statusLabels[$status] ?? $status;
            Session::flash(
                $ok ? 'success' : 'error',
                $ok ? "Le statut de votre annonce est désormais : « {$label} »." : 'Impossible de modifier le statut de cette annonce.'
            );
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
    }

    redirect('/module?key=marketplace');
}

function marketplace_controller_update_listing_status(MarketplaceController $controller): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    $id = (int)($_POST['id_produit'] ?? 0);
    $listingStatus = trim((string)($_POST['statut_annonce'] ?? 'publiee'));

    if ($id > 0) {
        try {
            $ok = Product::updateListingStatus($id, $listingStatus, (int)$user['id_user'], $user['nom_role']);
            $labels = Product::listingStatuses();
            $label = $labels[$listingStatus]['label'] ?? $listingStatus;
            Session::flash(
                $ok ? 'success' : 'error',
                $ok ? "État de l’annonce mis à jour : « {$label} »." : 'Action non autorisée sur cette annonce.'
            );
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
    }

    redirect(sanitize_internal_redirect($_POST['return_to'] ?? null));
}

function marketplace_controller_duplicate_product(MarketplaceController $controller): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    $id = (int)($_POST['id_produit'] ?? 0);
    if ($id > 0) {
        try {
            $newId = Product::duplicate($id, (int)$user['id_user'], $user['nom_role']);
            Session::flash(
                $newId ? 'success' : 'error',
                $newId ? 'Une copie de votre annonce a été créée avec succès dans votre espace !' : 'Impossible de dupliquer cette annonce.'
            );
        } catch (Throwable $e) {
            Session::flash('error', 'Erreur lors de la duplication de cette annonce.');
        }
    }

    redirect('/module?key=marketplace');
}

function marketplace_controller_set_primary_image(MarketplaceController $controller): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    $productId = (int)($_POST['id_produit'] ?? 0);
    $imageId = (int)($_POST['id_image'] ?? 0);

    $ok = Product::setPrimaryImage($productId, $imageId, (int)$user['id_user'], $user['nom_role']);
    Session::flash($ok ? 'success' : 'error', $ok ? 'Image principale mise à jour.' : 'Impossible de définir cette image.');
    redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/marketplace/produit?id=' . $productId));
}

function marketplace_controller_delete_image(MarketplaceController $controller): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    $productId = (int)($_POST['id_produit'] ?? 0);
    $imageId = (int)($_POST['id_image'] ?? 0);

    $ok = Product::deleteImage($productId, $imageId, (int)$user['id_user'], $user['nom_role']);
    Session::flash($ok ? 'success' : 'error', $ok ? 'Photo retirée de la galerie.' : 'Impossible de supprimer cette photo.');
    redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/marketplace/produit?id=' . $productId));
}

function marketplace_controller_order_product(MarketplaceController $controller): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    $id = (int)($_POST['id_produit'] ?? 0);
    $quantite = (float)($_POST['quantite'] ?? 1);
    $message = trim((string)($_POST['message'] ?? ''));
    $telephone = trim((string)($_POST['telephone'] ?? $user['telephone'] ?? ''));
    $modeRetrait = trim((string)($_POST['mode_retrait'] ?? 'retrait_ferme'));
    $adresseLivraison = trim((string)($_POST['adresse_livraison'] ?? ''));

    if ($id > 0 && $quantite > 0) {
        try {
            $product = Product::find($id);
            if ($product && (int)($product['id_agriculteur'] ?? 0) === (int)$user['id_user']) {
                throw new InvalidArgumentException('Vous ne pouvez pas commander votre propre produit.');
            }
            $orderId = Order::create([
                'id_produit'        => $id,
                'id_acheteur'       => (int)$user['id_user'],
                'quantite'          => $quantite,
                'telephone'         => $telephone,
                'message'           => $message,
                'mode_retrait'      => $modeRetrait,
                'adresse_livraison' => $adresseLivraison,
            ]);

            $product = $product ?: Product::find($id);
            $productName = $product['Produit'] ?? $product['nom'] ?? 'Produit';
            $sellerName = $product['Vendeur'] ?? 'le vendeur';

            Session::flash('success', "Votre commande #{$orderId} (paiement à la livraison) de {$quantite} unité(s) pour « {$productName} » a été enregistrée. {$sellerName} vous contactera pour finaliser le retrait ou la livraison.");
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        } catch (Throwable $e) {
            Session::flash('error', "Une erreur est survenue lors de l'enregistrement de votre commande.");
        }
    } else {
        Session::flash('error', 'Veuillez renseigner une quantité valide supérieure à 0.');
    }

    redirect(sanitize_internal_redirect($_POST['return_to'] ?? null));
}

function marketplace_controller_update_order_status(MarketplaceController $controller): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    $idCommande = (int)($_POST['id_commande'] ?? 0);
    $statut = trim((string)($_POST['statut'] ?? ''));
    $allowedStatuses = array_keys(Order::statuses());

    if ($idCommande > 0 && in_array($statut, $allowedStatuses, true)) {
        $ok = Order::updateStatus($idCommande, $statut, (int)$user['id_user'], $user['nom_role'] ?? 'acheteur');
        $statusLabels = Order::statuses();
        $label = $statusLabels[$statut]['label'] ?? $statut;
        Session::flash(
            $ok ? 'success' : 'error',
            $ok ? "La commande #{$idCommande} est désormais : « {$label} »." : 'Action non autorisée ou commande introuvable.'
        );
    } else {
        Session::flash('error', 'Paramètres de statut invalides.');
    }

    redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/module?key=marketplace#ordersSection'));
}

function marketplace_controller_add_comment(MarketplaceController $controller): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    $idProduit = (int)($_POST['id_produit'] ?? 0);
    $contenu = trim((string)($_POST['contenu'] ?? ''));
    $note = isset($_POST['note']) && $_POST['note'] !== '' ? (int)$_POST['note'] : null;

    try {
        Comment::create([
            'id_produit' => $idProduit,
            'id_user'    => (int)$user['id_user'],
            'contenu'    => $contenu,
            'note'       => $note,
        ]);
        Session::flash('success', "Votre commentaire / question a été publié avec succès sur l'annonce !");
    } catch (InvalidArgumentException $e) {
        Session::flash('error', $e->getMessage());
    } catch (Throwable $e) {
        Session::flash('error', 'Erreur lors de la publication de votre commentaire.');
    }

    redirect(sanitize_internal_redirect($_POST['return_to'] ?? null));
}

function marketplace_controller_delete_comment(MarketplaceController $controller): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    $idComment = (int)($_POST['id_commentaire'] ?? 0);
    if ($idComment > 0) {
        $ok = Comment::delete($idComment, (int)$user['id_user'], $user['nom_role'] ?? 'acheteur');
        Session::flash(
            $ok ? 'success' : 'error',
            $ok ? 'Le commentaire a été supprimé avec succès.' : 'Action impossible : vous ne pouvez pas supprimer ce commentaire.'
        );
    }

    redirect(sanitize_internal_redirect($_POST['return_to'] ?? null));
}

function marketplace_controller_submit_offer(MarketplaceController $controller): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    $productId = (int)($_POST['id_produit'] ?? 0);
    $prixPropose = (float)($_POST['prix_propose'] ?? 0);
    $quantite = (float)($_POST['quantite'] ?? 1);
    $message = trim((string)($_POST['message'] ?? ''));

    try {
        $offerId = Negotiation::submit($productId, (int)$user['id_user'], $prixPropose, $quantite, $message);
        Session::flash('success', "Votre offre (#{$offerId}) de " . number_format($prixPropose, 2, ',', ' ') . " DT a été transmise au vendeur.");
    } catch (InvalidArgumentException $e) {
        Session::flash('error', $e->getMessage());
    } catch (Throwable $e) {
        Session::flash('error', 'Erreur lors de l’envoi de votre offre.');
    }

    redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/marketplace/produit?id=' . $productId));
}

function marketplace_controller_respond_offer(MarketplaceController $controller): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    $offerId = (int)($_POST['id_negociation'] ?? 0);
    $decision = trim((string)($_POST['decision'] ?? ''));

    try {
        if ($decision === 'acceptee') {
            $res = Negotiation::accept($offerId, (int)$user['id_user'], $user['nom_role'] ?? 'agriculteur');
            Session::flash('success', "Offre #{$offerId} acceptée ! Le produit est réservé et la commande #{$res['order_id']} a été créée (paiement à la livraison).");
        } elseif ($decision === 'refusee') {
            $ok = Negotiation::reject($offerId, (int)$user['id_user'], $user['nom_role'] ?? 'agriculteur');
            Session::flash($ok ? 'success' : 'error', $ok ? "Offre #{$offerId} refusée." : 'Action non autorisée.');
        } else {
            Session::flash('error', 'Décision invalide.');
        }
    } catch (Throwable $e) {
        Session::flash('error', $e->getMessage());
    }

    redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/module?key=marketplace#offersSection'));
}

function marketplace_controller_cancel_offer(MarketplaceController $controller): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    $offerId = (int)($_POST['id_negociation'] ?? 0);
    $ok = Negotiation::cancel($offerId, (int)$user['id_user']);
    Session::flash($ok ? 'success' : 'error', $ok ? "Votre offre #{$offerId} a été annulée." : 'Impossible d’annuler cette offre.');

    redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/module?key=marketplace#offersSection'));
}

function marketplace_controller_place_bid(MarketplaceController $controller): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    $productId = (int)($_POST['id_produit'] ?? 0);
    $montant = (float)($_POST['montant'] ?? 0);

    try {
        $result = Auction::placeBid($productId, (int)$user['id_user'], $montant);
        Session::flash('success', "Enchère enregistrée avec succès à " . number_format($result['amount'], 2, ',', ' ') . " DT !");
    } catch (InvalidArgumentException $e) {
        Session::flash('error', $e->getMessage());
    } catch (Throwable $e) {
        Session::flash('error', 'Impossible d’enregistrer votre enchère pour le moment.');
    }

    redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/marketplace/produit?id=' . $productId));
}

function marketplace_controller_confirm_auction_purchase(MarketplaceController $controller): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    $auctionId = (int)($_POST['id_enchere'] ?? 0);
    try {
        $orderId = Auction::confirmPurchase($auctionId, (int)$user['id_user'], $user['nom_role'] ?? 'agriculteur', [
            'mode_retrait'      => $_POST['mode_retrait'] ?? 'retrait_ferme',
            'adresse_livraison' => $_POST['adresse_livraison'] ?? '',
            'telephone'         => $_POST['telephone'] ?? ($user['telephone'] ?? ''),
        ]);
        Session::flash('success', "Transaction d’enchère confirmée ! Commande #{$orderId} créée (paiement à la livraison).");
    } catch (Throwable $e) {
        Session::flash('error', $e->getMessage());
    }

    redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/module?key=marketplace#auctionsSection'));
}

function marketplace_controller_submit_review(MarketplaceController $controller): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    $orderId = (int)($_POST['id_commande'] ?? 0);
    $note = (int)($_POST['note'] ?? 0);
    $comment = trim((string)($_POST['commentaire'] ?? ''));

    try {
        SellerProfile::submitReview((int)$user['id_user'], $orderId, $note, $comment);
        Session::flash('success', 'Merci ! Votre avis vérifié sur le vendeur a été publié.');
    } catch (Throwable $e) {
        Session::flash('error', $e->getMessage());
    }

    redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/module?key=marketplace#ordersSection'));
}

function marketplace_controller_admin_delete_review(MarketplaceController $controller): void
{
    Auth::requireRole('administrateur');
    Auth::csrf();

    $reviewId = (int)($_POST['id_avis'] ?? 0);
    $ok = AdminCatalog::deleteSellerReview($reviewId);
    Session::flash($ok ? 'success' : 'error', $ok ? "L'avis #{$reviewId} a été supprimé." : 'Avis introuvable.');
    redirect('/module?key=avis');
}

function marketplace_controller_admin_verify_user(MarketplaceController $controller): void
{
    Auth::requireRole('administrateur');
    Auth::csrf();

    $targetId = (int)($_POST['id_user'] ?? 0);
    $verified = !empty($_POST['est_verifie']);
    $ok = AdminCatalog::toggleUserVerification($targetId, $verified);
    Session::flash(
        $ok ? 'success' : 'error',
        $ok ? ($verified ? 'Compte vendeur approuvé comme Vérifié ECOAGRI.' : 'Statut vérifié retiré.') : 'Utilisateur introuvable.'
    );
    redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/module?key=parametres'));
}

function marketplace_controller_toggle_favorite(MarketplaceController $controller): void
{
    $user = Auth::user();
    $isFetch = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch');

    if (!$user) {
        if ($isFetch) {
            $controller->jsonResponse(['ok' => false, 'error' => 'Authentification requise.'], 401);
        }
        Auth::requireUser();
        return;
    }

    $token = $_POST['csrf'] ?? null;
    if (!Session::checkCsrf(is_string($token) ? $token : null)) {
        if ($isFetch) {
            $controller->jsonResponse(['ok' => false, 'error' => 'Session expirée.'], 419);
        }
        http_response_code(419);
        exit('Session expirée.');
    }

    $productId = (int)($_POST['id_produit'] ?? 0);
    try {
        $added = Favorite::toggle((int)$user['id_user'], $productId);
        $ids = Favorite::idsForUser((int)$user['id_user']);
        if ($isFetch) {
            $controller->jsonResponse(['ok' => true, 'added' => $added, 'count' => count($ids), 'favorites' => $ids]);
        }
        Session::flash('success', $added ? 'Annonce ajoutée à vos favoris.' : 'Annonce retirée de vos favoris.');
    } catch (Throwable $e) {
        if ($isFetch) {
            $controller->jsonResponse(['ok' => false, 'error' => $e->getMessage()], 400);
        }
        Session::flash('error', $e->getMessage());
    }

    redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/marketplace'));
}

function marketplace_controller_mark_notifications_read(MarketplaceController $controller): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    $notifId = (int)($_POST['id_notification'] ?? 0);
    if ($notifId > 0) {
        Notification::markRead($notifId, (int)$user['id_user']);
    } else {
        Notification::markAllRead((int)$user['id_user']);
    }

    redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/notifications'));
}

function marketplace_controller_price_assistant(MarketplaceController $controller): void
{
    Auth::requireUser();
    $estimate = PriceAssistant::estimate([
        'categorie'   => $_GET['categorie'] ?? '',
        'nom'         => $_GET['nom'] ?? '',
        'gouvernorat' => $_GET['gouvernorat'] ?? '',
        'quantite'    => $_GET['quantite'] ?? 0,
        'qualite'     => $_GET['qualite'] ?? '',
        'etat'        => $_GET['etat'] ?? '',
        'unite'       => $_GET['unite'] ?? 'kg',
    ]);
    $controller->jsonResponse(['ok' => true, 'estimate' => $estimate]);
}

function marketplace_controller_admin_create_category_type(MarketplaceController $controller): void
{
    Auth::requireRole('administrateur');
    Auth::csrf();

    $categoryId = (int)($_POST['id_categorie'] ?? 0);
    $name = trim((string)($_POST['nom'] ?? ''));
    $defaultUnit = trim((string)($_POST['unite_defaut'] ?? 'kg'));
    $isCustomizable = !empty($_POST['est_personnalisable']);
    $order = (int)($_POST['ordre'] ?? 50);

    try {
        Category::createType($categoryId, $name, $defaultUnit, $isCustomizable, $order);
        Session::flash('success', "Le type de produit « {$name} » a été ajouté avec succès.");
    } catch (Throwable $e) {
        Session::flash('error', $e->getMessage());
    }

    redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/module?key=categories'));
}

function marketplace_controller_admin_update_category_type(MarketplaceController $controller): void
{
    Auth::requireRole('administrateur');
    Auth::csrf();

    $typeId = (int)($_POST['id_sous_categorie'] ?? 0);
    $categoryId = (int)($_POST['id_categorie'] ?? 0);
    $name = trim((string)($_POST['nom'] ?? ''));
    $defaultUnit = trim((string)($_POST['unite_defaut'] ?? 'kg'));
    $isCustomizable = !empty($_POST['est_personnalisable']);
    $order = (int)($_POST['ordre'] ?? 50);

    try {
        Category::updateType($typeId, $categoryId, $name, $defaultUnit, $isCustomizable, $order);
        Session::flash('success', "Le type de produit « {$name} » a été mis à jour.");
    } catch (Throwable $e) {
        Session::flash('error', $e->getMessage());
    }

    redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/module?key=categories'));
}

function marketplace_controller_admin_toggle_category_type_status(MarketplaceController $controller): void
{
    Auth::requireRole('administrateur');
    Auth::csrf();

    $typeId = (int)($_POST['id_sous_categorie'] ?? 0);
    $active = !empty($_POST['est_active']);

    try {
        Category::toggleTypeActive($typeId, $active);
        Session::flash('success', $active ? 'Type de produit activé.' : 'Type de produit désactivé.');
    } catch (Throwable $e) {
        Session::flash('error', $e->getMessage());
    }

    redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/module?key=categories'));
}

function marketplace_controller_admin_delete_category_type(MarketplaceController $controller): void
{
    Auth::requireRole('administrateur');
    Auth::csrf();

    $typeId = (int)($_POST['id_sous_categorie'] ?? 0);
    $reassignId = !empty($_POST['reassign_to_id']) ? (int)$_POST['reassign_to_id'] : null;

    try {
        Category::deleteOrReassignType($typeId, $reassignId);
        Session::flash('success', 'Type de produit supprimé avec succès.');
    } catch (Throwable $e) {
        Session::flash('error', $e->getMessage());
    }

    redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/module?key=categories'));
}
