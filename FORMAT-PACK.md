# Format de pack pédagogique — CIEL Manager v0.1

L'archive ZIP contient directement `manifest.json` à sa racine, sans dossier enveloppant.

```text
manifest.json
fiches/introduction.md
fiches/diagnostic.md
images/schema.svg
ressources/aide-memoire.pdf
```

## Manifest JSON (UTF-8)

```json
{
  "id": "adressage-ipv4",
  "version": "1.0.0",
  "title": "Adressage IPv4",
  "description": "Comprendre les adresses IP et les masques.",
  "category": "Réseaux",
  "level": "Seconde",
  "status": "draft",
  "fiches": [
    {"id": "introduction", "title": "Les bases"},
    {"id": "diagnostic", "title": "Diagnostic IP"}
  ]
}
```

- Identifiants ASCII minuscules : lettres, chiffres et tirets, 1 à 80 caractères, premier caractère alphanumérique. L'identifiant du cours est permanent, les identifiants des fiches sont uniques dans le cours. Chaque fiche déclarée possède `fiches/<id>.md` et aucune fiche non déclarée n'est autorisée.
- Version numérique `x.y.z`, niveau exact `Seconde`, `Première` ou `Terminale`. Catégorie libre ; les catégories publiées apparaissent automatiquement dans le catalogue. L'état du manifest est `draft` ou `published` ; à l'import, le choix de l'administrateur prime.
- Une à 100 fiches, 500 000 octets maximum de Markdown par fiche. Pack décompressé limité à 25 Mio, fichier individuel à 12 Mio, envoi HTTP à 32 Mio. Pas de liens symboliques exploités ni extraction directe sur le système de fichiers : les contenus sont lus puis validés.
- Images et ressources dans des dossiers plats : PNG, JPEG, GIF, WebP, SVG, PDF, TXT. Noms ASCII avec lettres/chiffres/points/tirets/underscore. Les SVG sont servis avec une politique CSP restrictive, et les PDF/TXT en téléchargement. Pas de HTML ni JS importable.

## Markdown pris en charge

Titres `#`, `##`, listes simples, gras `**texte**`, italique `*texte*`, citations `>`, blocs de code avec triples accents graves et langage, tableaux à barres verticales avec ligne de séparation, liens HTTP(S), séparateurs `---`. Les paragraphes sont rendus ligne par ligne ; pas de listes imbriquées ni de HTML. Les images doivent être dans le pack, pas distantes.

```markdown
# Objectifs pédagogiques
- Identifier les notions essentielles.

# Explications
Une notion en **gras** et une commande `ip addr`.

![Schéma du réseau](images/schema.svg)

| Commande | Fonction |
| --- | --- |
| ip addr | Affiche les adresses |

> À retenir : vérifier le masque de sous-réseau.

[Support PDF](ressources/aide-memoire.pdf)
```

Proposition pédagogique : objectifs, prérequis, notions essentielles, procédure pas à pas, exemple, pièges fréquents, à retenir, exercice d'application. Les exemples de démonstration ne constituent pas un programme officiel complet ni une correspondance vérifiée avec le référentiel.

Pour mettre à jour un cours : reprendre le même identifiant, incrémenter la version, inclure **toutes** les fiches et ressources de la nouvelle version (le pack remplace le contenu courant ; il ne s'agit pas d'un patch différentiel).
