  <div id="editUserModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h2><i class="fas fa-user-edit"></i> Modifier l'utilisateur</h2>
        <button type="button" class="close-btn" id="closeModalBtn" aria-label="Fermer">&times;</button>
      </div>
      <div class="modal-body">
        <form id="editUserForm">
          <input type="hidden" id="editUserId">
          <div class="field-row">
            <div class="field"><label for="editPrenom">Prénom</label><input type="text" id="editPrenom" required></div>
            <div class="field"><label for="editNom">Nom</label><input type="text" id="editNom" required></div>
          </div>
          <div class="field"><label for="editEmail">Email</label><input type="email" id="editEmail" required></div>
          <div class="field"><label for="editTelephone">Téléphone</label><input type="tel" id="editTelephone" required></div>
          <div class="field">
            <label for="editRole">Rôle</label>
            <select id="editRole" required>
              <option value="Agriculteur">🌱 Agriculteur</option>
              <option value="Conseiller">📋 Conseiller</option>
              <option value="Acheteur">🛒 Acheteur</option>
              <option value="Administrateur">🛡️ Administrateur</option>
            </select>
          </div>
          <div class="field"><label for="editPassword">Nouveau mot de passe <small>(laisser vide pour ne pas changer)</small></label><input type="password" id="editPassword" placeholder="••••••••"></div>
          <div class="modal-actions">
            <button type="button" class="btn-secondary" id="cancelEditBtn">Annuler</button>
            <button type="submit" class="btn-primary" style="width:auto;"><i class="fas fa-check"></i> Enregistrer</button>
          </div>
        </form>
      </div>
    </div>
  </div>
