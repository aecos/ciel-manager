# Mise à jour 0.1.1 — Docker Standalone / Portainer

Conserver le volume ciel_data et la variable CIEL_ADMIN_HASH existante. Sauvegarder le volume avant mise à jour (à l'arrêt). Publier le code sur le dépôt Git existant, créer le tag v0.1.1, attendre GitHub Actions puis modifier le tag image dans Portainer en 0.1.1 et redéployer. Ne pas supprimer le volume.

Connexion initiale : identifiant admin, mot de passe existant. Les anciennes sessions ne sont plus valides. Administration > Utilisateurs : créer les comptes individuels, sans inscription publique ni classes. Le compte admin initial reste configuré par Docker. Les comptes supplémentaires sont dans /data/users.json, avec mots de passe hachés. Les sauvegardes ZIP pédagogiques ne contiennent pas les comptes ; sauvegarder le volume complet. Les modifications de compte invalident les sessions concernées. Les mots de passe des comptes supplémentaires sont réinitialisables par un administrateur (12 à 72 octets). Utiliser HTTPS et CIEL_SECURE_COOKIE=1 en production. La limitation de connexion est par adresse IP (derrière un proxy, elle peut être partagée).

Le retour à 0.1.0 réouvre les cours au public : ne pas le faire sur une instance exposée sans protection externe.
