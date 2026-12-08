# installer les dependances
``composer install``

# pour demarer le projet
composer start


# migration 
creer un fichier de sql dans migrations
puis executer le
~~php migrate~~ pour executer la migration 

# util
 cd projet-fligth\app\database
sqlite3 database.sqlite
.table


# migration avec run way(document)
### creer une model pour migration 
``php runway make:migration create_utilisateur``

### executer le migration
``php runway migrate``

### Exécuter les migrations
sqlite3 database.sqlite < projet-fligth\app\migrations\001_create_utilisateur.sql
sqlite3 database/database.sqlite < database/migrations/002_insert_utilisateurs.sql

### Vérifier les données
sqlite3 database/database.sqlite

partitionning : pour le gain de vitesse , instance 1 ihan fa fichier samyhafa


