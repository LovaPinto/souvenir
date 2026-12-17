#!/bin/bash

set -euo pipefail

BASE="http://localhost:8000/api/v1"
DOSSIER="${1:-/tmp/my-memories-v1-avant}"

: "${SESSION_ID:?Session manquante}"
: "${CSRF:?Jeton CSRF manquant}"

mkdir -p "$DOSSIER"

tester() {
    local nom="$1"
    shift

    curl -sS \
        -b "PHPSESSID=$SESSION_ID" \
        -H "X-CSRF-Token: $CSRF" \
        -o "$DOSSIER/$nom.json" \
        -w '%{http_code}\n' \
        "$@" > "$DOSSIER/$nom.status"
}

# 1. Liste des commandes
tester liste "$BASE/commandes"

# 2. Une commande existante
tester une "$BASE/commandes/1"

# 3. Commande inexistante
tester introuvable "$BASE/commandes/99999"

# 4. Création invalide
tester validation \
    -X POST "$BASE/commandes" \
    -H "Content-Type: application/json" \
    -d '{"client_id":1,"adresse_livraison":"Ambohipo","lignes":[{"produit_id":3,"quantite":-5}]}'

# 5. Modification invalide
tester modification_invalide \
    -X PUT "$BASE/commandes/1" \
    -H "Content-Type: application/json" \
    -d '{"adresse_livraison":""}'

# 6. Suppression d'une commande inexistante
tester suppression_introuvable \
    -X DELETE "$BASE/commandes/99999"

echo "Résultats enregistrés dans $DOSSIER"

grep -H . "$DOSSIER"/*.status
