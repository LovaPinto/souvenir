#!/bin/bash

set -euo pipefail

PORT="$1"
VERSION="$2"
DOSSIER="$3"

BASE="http://127.0.0.1:$PORT/api/$VERSION"

: "${SESSION_TEST:?Session de test manquante}"

mkdir -p "$DOSSIER"

# Récupérer les jetons du formulaire
PAGE=$(curl -fsS \
    -b "PHPSESSID=$SESSION_TEST" \
    "http://127.0.0.1:$PORT/gestionnaire/commandes/ajouter")

mapfile -t TOKENS < <(
    printf '%s' "$PAGE" | python3 -c '
import sys
from html.parser import HTMLParser

class Parser(HTMLParser):
    def __init__(self):
        super().__init__()
        self.tokens = {}

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == "input":
            name = attrs.get("name")
            if name in ("csrf", "form_token"):
                self.tokens[name] = attrs.get("value", "")

parser = Parser()
parser.feed(sys.stdin.read())
print(parser.tokens.get("csrf", ""))
print(parser.tokens.get("form_token", ""))
'
)

CSRF="${TOKENS[0]:-}"
FORM_TOKEN="${TOKENS[1]:-}"

if [ -z "$CSRF" ] || [ -z "$FORM_TOKEN" ]; then
    echo "Impossible de récupérer les jetons"
    exit 1
fi

# POST : Création
HEADERS=$(mktemp)
trap 'rm -f "$HEADERS"' EXIT

curl -sS -X POST "$BASE/commandes" \
    -b "PHPSESSID=$SESSION_TEST" \
    -H "Content-Type: application/json" \
    -H "X-CSRF-Token: $CSRF" \
    -H "X-Form-Token: $FORM_TOKEN" \
    -d '{"client_id":1,"adresse_livraison":"Test regression API","lignes":[{"produit_id":3,"quantite":1}]}' \
    -D "$HEADERS" \
    -o "$DOSSIER/post.json" \
    -w '%{http_code}\n' > "$DOSSIER/post.status"

if [ "$(cat "$DOSSIER/post.status")" != "201" ]; then
    echo "Échec de la création"
    cat "$DOSSIER/post.status"
    exit 1
fi

# Récupérer l'identifiant de la nouvelle commande
ID=$(awk 'tolower($1)=="location:" {
    gsub(/\r/, "", $2)
    n=split($2,a,"/")
    print a[n]
}' "$HEADERS")

if ! [[ "$ID" =~ ^[0-9]+$ ]]; then
    echo "Identifiant de commande introuvable"
    exit 1
fi

echo "Commande de test créée : $ID"

# PUT : Modification
curl -sS -X PUT "$BASE/commandes/$ID" \
    -b "PHPSESSID=$SESSION_TEST" \
    -H "Content-Type: application/json" \
    -H "X-CSRF-Token: $CSRF" \
    -d '{"adresse_livraison":"Adresse modifiee"}' \
    -o "$DOSSIER/put.json" \
    -w '%{http_code}\n' > "$DOSSIER/put.status"

if [ "$(cat "$DOSSIER/put.status")" != "200" ]; then
    echo "Échec de la modification"
    exit 1
fi

# DELETE : Annulation
curl -sS -X DELETE "$BASE/commandes/$ID" \
    -b "PHPSESSID=$SESSION_TEST" \
    -H "X-CSRF-Token: $CSRF" \
    -o "$DOSSIER/delete.json" \
    -w '%{http_code}\n' > "$DOSSIER/delete.status"

if [ "$(cat "$DOSSIER/delete.status")" != "204" ]; then
    echo "Échec de l'annulation"
    exit 1
fi

# Vérification finale de la commande
curl -sS -b "PHPSESSID=$SESSION_TEST" \
    "$BASE/commandes/$ID" \
    -o "$DOSSIER/commande_finale.json"

grep -H . "$DOSSIER"/*.status

cat "$DOSSIER/commande_finale.json"
echo
