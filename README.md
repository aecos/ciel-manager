> v0.1.7 : seules les catégories sont colorées ; les titres des cours et fiches retrouvent leur couleur d’origine.

> v0.1.6 : couleurs automatiques des domaines dans le catalogue, les titres des cours et fiches, le menu latéral et le tableau de bord. Palette adaptée aux thèmes clair et sombre ; catégories inconnues en gris. Aucun changement de données.

> v0.1.5 : Administration → Utilisateurs affiche les 10 dernières connexions réussies de chaque compte, admin inclus. Les journaux sont conservés dans /data/login-history, supprimés avec le compte et accessibles aux administrateurs uniquement. Les IP sont celles de REMOTE_ADDR (proxy éventuel), les heures sont affichées en Europe/Paris. Aucun historique antérieur à la mise à jour. Informer les utilisateurs de cette journalisation et définir une durée de conservation adaptée.

> v0.1.2 : sur une installation neuve sans CIEL_ADMIN_HASH, ouvrir le site sur un réseau privé pour créer le mot de passe admin avant toute exposition. Pour une migration avec un hash existant, se connecter avec l’ancien mot de passe puis choisir le nouveau. Le hash persistant /data/admin-password.json prévaut ensuite sur la configuration Docker. Sauvegarder le volume complet. Mon compte permet de changer son mot de passe.

> Version 0.1.1 : consulter UPDATE-0.1.1.md pour la migration et les nouveaux comptes. Les descriptions historiques de l’accès public ci-dessous ne s’appliquent plus.

# CIEL Manager — v0.1.0

Plateforme publique de fiches réflexes Bac Pro CIEL, administration privée, PHP 8.3 + Apache, sans base de données externe. Les données sont dans `/data`, jamais dans le répertoire web. Trois cours (quatre fiches) de démonstration sont initialisés au premier démarrage seulement.

## 1. Essai rapide (Docker Compose)

Sur une machine disposant de Docker et Compose, depuis la racine du projet :

```bash
read -rsp 'Mot de passe administrateur : ' CIEL_PASSWORD; echo
CIEL_ADMIN_HASH=$(printf '%s' "$CIEL_PASSWORD" | docker run --rm -i php:8.3-cli php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT);')
unset CIEL_PASSWORD
printf "CIEL_ADMIN_HASH='%s'\nCIEL_SECURE_COOKIE=0\n" "$CIEL_ADMIN_HASH" > .env
chmod 600 .env
unset CIEL_ADMIN_HASH
docker compose up -d --build
```

Ouvrir `http://ADRESSE_DU_SERVEUR:8080/`. La roue dentée ouvre l'administration. Ce mode HTTP est réservé à un réseau de test de confiance. En production, utiliser HTTPS et `CIEL_SECURE_COOKIE=1`.

## 2. Déploiement Docker Swarm / Portainer

### Publier l'image

1. Créer un dépôt GitHub (par exemple `ciel-manager`) et y pousser les fichiers, y compris `.github/workflows/docker.yml`.
2. Créer et pousser le tag `v0.1.0` :

```bash
git add .
git commit -m 'CIEL Manager v0.1.0'
git tag v0.1.0
git push origin HEAD
git push origin v0.1.0
```

Le workflow construit et pousse l'image `ghcr.io/PROPRIETAIRE/DEPOT:0.1.0` et `latest`. Utiliser le tag explicite en production. Le package GHCR peut être privé : ajouter le registre et un jeton de lecture de packages dans Portainer ou rendre le package public si voulu. Créer aussi une GitHub Release `v0.1.0` pour la vérification de version dans l'application (un tag seul ne suffit pas).

Alternative locale : `docker build -t ciel-manager:0.1.0 .` sur le nœud de test ; pour Swarm en production, utiliser un registre accessible aux nœuds.

### Préparer le nœud et le stockage

Depuis un manager Swarm, remplacer `NOM_DU_NOEUD` par le nœud qui hébergera les données :

```bash
docker node update --label-add ciel_data=true NOM_DU_NOEUD
```

Sur **ce même nœud**, créer le volume :

```bash
docker volume create ciel_data
```

Ce modèle est volontairement mono-réplique avec volume local et contrainte de placement. Si le nœud tombe, l'application attend son retour ; il n'y a pas de bascule automatique. Ne pas attribuer ce label à plusieurs nœuds utilisant des volumes locaux distincts. Pour un stockage partagé, monter le même volume sur les nœuds concernés (droits www-data UID/GID 33, verrouillage `flock` et renommage atomique fonctionnels), et conserver une seule réplique tant que les sessions PHP ne sont pas partagées. Un volume préexistant non vide doit être accessible en écriture par www-data.

### Créer le secret admin

Sur le manager (avec accès à Docker) :

```bash
read -rsp 'Mot de passe administrateur : ' CIEL_PASSWORD; echo
printf '%s' "$CIEL_PASSWORD" | docker run --rm -i php:8.3-cli php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT);' | docker secret create ciel_admin_hash -
unset CIEL_PASSWORD
```

Choisir un mot de passe unique et robuste. Ne jamais mettre de mot de passe en clair dans le YAML. Pour changer le mot de passe, créer un secret avec un nouveau nom, modifier la source du secret dans la stack en gardant la cible `ciel_admin_hash`, puis redéployer.

### Déployer

Dans Portainer > Stacks > Add stack, coller `deploy/stack.yml` ou utiliser le mode dépôt Git. Nom suggéré : `ciel-manager`. Variables :

- `CIEL_IMAGE=ghcr.io/proprietaire/depot:0.1.0` (en minuscules, remplacer par le véritable nom).
- `CIEL_GITHUB_REPO=proprietaire/depot` (optionnel, pour consulter les releases publiques).

Le port 8080 est publié en ingress : adapter au réseau et au reverse proxy. Utiliser HTTPS via le proxy, limiter l'accès direct au port backend (pare-feu ou réseau overlay du proxy), et conserver `CIEL_SECURE_COOKIE: '1'`. Pour un essai HTTP temporaire seulement, passer à `'0'`, sinon le navigateur ne renverra pas le cookie de session. En cas d'utilisation du mode Git, spécifier `deploy/stack.yml` comme chemin de fichier Compose. Le volume et le secret externes doivent déjà exister. Le service doit passer à 1/1.

## 3. Mise à jour du moteur

Modifier le fichier `VERSION`, créer un nouveau tag cohérent (`v0.1.1`, etc.), pousser et attendre la réussite du workflow. Créer la release GitHub correspondante. Dans Portainer, mettre à jour `CIEL_IMAGE` dans la stack, activer le pull si nécessaire, puis redéployer. Aucune modification des cours n'est requise. La stack utilise un remplacement stop-first (brève coupure) et rollback sur échec détecté. Pour revenir en arrière, remettre l'ancien tag ou utiliser le rollback Swarm. Faire une sauvegarde avant toute montée de version.

Le bouton « Vérifier les mises à jour » interroge uniquement l'API GitHub pour un dépôt public configuré. Il ne déploie rien. Le webhook de Portainer n'est pas activé dans cette version (il dépend de la configuration/édition de Portainer). Aucun socket Docker n'est monté dans le conteneur web. La procédure de publication doit être effectuée par le propriétaire du dépôt ; aucun registre ou dépôt distant n'a été créé par ce livrable.

## 4. Gestion du contenu

Administration > Nouveau cours : renseigner les métadonnées, ajouter une ou plusieurs fiches Markdown, prévisualiser, puis enregistrer en brouillon ou publié. Un identifiant de cours permanent ne doit pas être réutilisé pour un autre sujet. Le formulaire suggère automatiquement la version patch suivante ; les révisions restent distinctes même si le numéro est réutilisé.

Administration > Importer un pack : choisir un ZIP, analyser, puis confirmer. Si l'identifiant existe, une confirmation supplémentaire est exigée. Le nouveau cours reste en brouillon sauf publication explicite. Les anciennes révisions restent disponibles. L'import ne nécessite ni redémarrage ni reconstruction de l'image. Un fichier d'exemple est inclus : `examples/dhcp-demonstration.zip`.

Voir [FORMAT-PACK.md](FORMAT-PACK.md) pour produire de nouveaux packs. Le Markdown est un sous-ensemble volontairement simple (pas de HTML brut, de LaTeX, de tableaux complexes, ni de scripts). Les liens et images suivent les règles documentées.

## 5. Sauvegarde et restauration

Administration > Système : export ZIP des cours actifs (y compris brouillons) et des catégories, limité à 25 Mio de données non compressées. La restauration web fusionne les cours par identifiant ; elle ne supprime pas les autres cours et conserve les anciennes révisions. Elle valide les fichiers avant écriture, mais n'est pas une transaction globale en cas de panne de stockage.

Pour une sauvegarde complète, y compris historique et cours retirés, arrêter le service et sauvegarder **sur le nœud de stockage** tout le volume `/data`. Exemple (depuis le manager, puis sur le nœud de stockage pour la copie) :

```bash
docker service scale ciel-manager_ciel=0
# Sur le nœud de stockage, depuis un dossier de sauvegardes protégé :
docker run --rm -v ciel_data:/data:ro -v "$PWD":/backup alpine tar -czf /backup/ciel-data.tar.gz -C /data .
# Depuis le manager :
docker service scale ciel-manager_ciel=1
```

Adapter le nom du service au nom de la stack. Protéger l'archive (elle contient aussi les brouillons). Restaurer sur un volume vide, service arrêté, avec conservation des propriétaires. Le secret Swarm est géré séparément. L'historique n'a pas de purge automatique ; surveiller l'espace disque. Le stockage utilise des révisions immuables et un pointeur atomique par cours.

## 6. Tests et limites

- Tests syntaxiques PHP et JavaScript ; tests HTTP `tests/smoke.py` avec serveur PHP local et stockage temporaire.
- Le script `tests/smoke.py` crée un cours de test : ne l'exécuter que sur une instance jetable.
- Le conteneur Docker fournit l'extension PHP ZIP. Le serveur de test utilisé pour préparer cette archive ne disposait ni de Docker ni de cette extension ; les imports/exports ZIP et le déploiement Swarm sont donc à valider sur l'instance cible. L'archive d'exemple a été vérifiée avec Python. Les tests de navigation dans Chromium n'ont pas pu démarrer (accès HTTP local bloqué par la politique du navigateur de test) ; le rendu visuel et les interactions JavaScript restent à contrôler sur l'instance cible.
- Authentification admin unique, session, CSRF, limite de tentatives par IP, cookies sécurisés en production. Derrière un reverse proxy, les tentatives peuvent partager l'IP du proxy ; prévoir un filtrage côté proxy. Pas de comptes élèves, pas de suivi individuel, pas de QCM interactifs dans cette version. Les données sont publiques uniquement si publiées. Le contrôle de sécurité n'est pas un audit exhaustif.

## Laboratoire électronique (0.1.4)

Déployer Velxio séparément. Configurer `CIEL_VELXIO_URL` dans l'environnement du service CIEL avec l'URL accessible aux navigateurs (ex. `http://192.168.1.10:3080`). Le menu Laboratoire est accessible aux comptes connectés. La page affiche une capture d'écran statique de la documentation officielle. Le bouton Ouvrir Velxio ouvre le simulateur dans un nouvel onglet. L'ancienne variable `CIEL_VELXIO_EMBED` est ignorée et peut être supprimée. Ne pas utiliser un nom DNS interne Docker comme URL publique. L'authentification CIEL ne protège pas directement Velxio : restreindre son accès réseau ou utiliser un proxy d'authentification. Aucun changement de volume CIEL nécessaire.

Capture d'écran : projet [Velxio](https://github.com/davidmonterocrespo24/velxio), fichier `docs/img/screens/editor-esp32-blink.png`, licence AGPL-3.0 (voir `third-party/velxio-LICENSE`). Image non modifiée.
