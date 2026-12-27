<?php

class MarketplaceApiController extends Controller
{
    public function toggleFavorite(): void
    {
        $user = Auth::user();
        $isFetch = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch');

        if (!$user) {
            if ($isFetch) {
                $this->jsonResponse(['ok' => false, 'error' => 'Authentification requise.'], 401);
            }
            Auth::requireUser();
            return;
        }

        $token = $_POST['csrf'] ?? null;
        if (!Session::checkCsrf(is_string($token) ? $token : null)) {
            if ($isFetch) {
                $this->jsonResponse(['ok' => false, 'error' => 'Session expirée.'], 419);
            }
            http_response_code(419);
            exit('Session expirée.');
        }

        $productId = (int)($_POST['id_produit'] ?? 0);
        $marketplace = new MarketplaceController();
        try {
            $added = $marketplace->toggleFavoriteByUser((int)$user['id_user'], $productId);
            $ids = $marketplace->favoriteIdsForUser((int)$user['id_user']);
            if ($isFetch) {
                $this->jsonResponse(['ok' => true, 'added' => $added, 'count' => count($ids), 'favorites' => $ids]);
            }
            Session::flash('success', $added ? 'Annonce ajoutée à vos favoris.' : 'Annonce retirée de vos favoris.');
        } catch (InvalidArgumentException $e) {
            if ($isFetch) {
                $this->jsonResponse(['ok' => false, 'error' => $e->getMessage()], 400);
            }
            Session::flash('error', $e->getMessage());
        } catch (PDOException $e) {
            error_log('MarketplaceApiController::toggleFavorite error: ' . $e->getMessage());
            if ($isFetch) {
                $this->jsonResponse(['ok' => false, 'error' => 'Erreur serveur.'], 500);
            }
            Session::flash('error', 'Erreur lors de la mise à jour des favoris.');
        }

        redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/marketplace'));
    }
}
