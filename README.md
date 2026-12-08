## 📋 Utilisation

### Enregistrer une partie

1. Connectez-vous
2. Cliquez sur "➕ Nouvelle Partie"
3. Sélectionnez 4 ou 5 joueurs
4. Choisissez le preneur et l'appelé (si 5 joueurs)
5. Saisissez le contrat, les points et les bouts
6. Ajoutez les bonus éventuels
7. Le résultat est calculé automatiquement !

### Calculer les scores

Les scores sont calculés automatiquement selon les règles officielles du tarot :
- **Seuils** : 0 bout = 56 pts, 1 bout = 51 pts, 2 bouts = 41 pts, 3 bouts = 36 pts
- **Formule** : (25 + écart) × multiplicateur du contrat
- **Répartition** :
  - À 4 joueurs : preneur ×3, chaque défenseur ×1
  - À 5 joueurs avec appelé : preneur ×2, appelé ×1, chaque défenseur ×1
  - À 5 joueurs sans appelé : preneur ×4, chaque défenseur ×1
- **Bonus** : petit au bout, poignées, chelem, misères (têtes/atouts)

### Gérer les utilisateurs

1. Connectez-vous
2. Allez dans "⚙️ Administration"
3. Vous pouvez :
   - Créer de nouveaux joueurs
   - Modifier les comptes existants
   - Supprimer des joueurs (sauf vous-même)

### Wrapped et titres

- Le meilleur mate est le joueur avec lequel vous avez gagné le plus de points en étant dans la même équipe, en attaque ou en défense. Seules vos parties avec un score positif sont comptées.
- À partir de 2026, le premier du classement à la fin du 31 décembre reçoit le titre permanent « Champion du monde » de cette année. En cas d'égalité, le compte créé en premier l'emporte.
- Le titre est enregistré lors de la première consultation du classement après la fin de l'année. Le score de clôture est reconstitué à partir du classement actuel et des scores des parties jouées après le 31 décembre ; une fois enregistré, le titre ne change plus.
- Exécuter `php artisan migrate` lors du déploiement pour créer la table des titres.

## 🛠️ Technologies utilisées

- **Backend** : Laravel 11
- **Frontend** : Blade, Alpine.js, Tailwind CSS
- **Base de données** : MySQL
- **Authentification** : Laravel Breeze

## 📝 Licence

Ce projet est open-source.

---

Bon jeu ! 🎴
