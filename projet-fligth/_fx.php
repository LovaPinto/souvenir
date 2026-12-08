<?php
$p = __DIR__ . '/app/Controller/SouvenirController.php';
$c = file_get_contents($p);
$old = "    private int \$utilisateurId = 1;";
if (strpos($c,$old)!==false){
  // replace the whole constructor block
  $start = strpos($c, "    private int \$utilisateurId = 1;");
  $end = strpos($c, "    // ==========================================\n    // PROTECTION CSRF");
  $new = "    private int \$utilisateurId = 0;

    // ==========================================
    // CONSTRUCTEUR ET CONNEXION SQLITE3
    // ==========================================

    public function __construct(Session \$session)
    {
        \$this->session = \$session;

        \$user = \$this->session->get('utilisateur');
        \$this->utilisateurId = is_array(\$user) ? (int) (\$user['id'] ?? 0) : 0;

        \$db = new PDO('sqlite:' . __DIR__ . '/../database/database.sqlite');
        \$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        \$db->exec('PRAGMA foreign_keys = ON');

        \$this->model = new Souvenir(\$db);
        \$this->categorieModel = new Categorie(\$db);
    }

";
  file_put_contents($p, substr($c,0,$start).$new.substr($c,$end));
  echo "OK\n";
} else { echo "NO\n"; }
