<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\FormToken;
use flight\Session;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

class GestionnaireCommerceViewsTest extends TestCase
{
    private Environment $twig;

    /** @var array<string, mixed> */
    private array $base;

    protected function setUp(): void
    {
        $this->twig = new Environment(
            new FilesystemLoader(dirname(__DIR__, 2) . '/app/views')
        );

        $this->base = [
            'title' => 'Espace gestionnaire',
            'heading' => 'Espace gestionnaire',
            'active_section' => '',
            'menu_items' => [],
            'utilisateur' => [],
            'csrf_token' => 'csrf-value',
            'form_token' => 'form-token',
            'success' => null,
            'error' => null,
            'base_url' => '/',
            'erreurs' => [],
            'tailles_page' => [10, 25, 50],
            'tris' => ['nom_asc' => 'Nom (A → Z)'],
            'categories' => [['id' => 1, 'nom' => 'Albums photo']],
            'clients' => [['id' => 1, 'prenom' => 'Aina', 'nom' => 'Rakoto']],
            'produits' => [[
                'id' => 1,
                'nom' => 'Album photo cuir',
                'prix_ariary' => 85000,
                'stock' => 10,
                'categorie_nom' => 'Albums photo',
            ]],
        ];
    }

    public function testClientFormUsesSingleSlashActionAndNoJavaScript(): void
    {
        $html = $this->twig->render('gestionnaire/clients/formulaire.twig', $this->base + [
            'base_path' => 'gestionnaire/clients',
            'valeurs' => [
                'nom' => 'Rakoto',
                'prenom' => 'Aina',
                'email' => '',
                'telephone' => '',
                'adresse' => '',
                'ville' => '',
                'notes' => '',
            ],
            'est_modification' => false,
            'client' => null,
        ]);

        self::assertStringContainsString(
            'action="/gestionnaire/clients/ajouter"',
            $html
        );
        $this->assertNoProtocolRelativeUrlOrScript($html);
    }

    public function testProductFormsUseSingleSlashActions(): void
    {
        $add = $this->twig->render('gestionnaire/produits/formulaire.twig', $this->base + [
            'base_path' => 'gestionnaire/produits',
            'valeurs' => [
                'nom' => 'Album',
                'description' => 'Description',
                'categorie_produit_id' => 1,
                'prix_ariary' => 85000,
                'stock_initial' => 10,
                'supprimer_image' => '',
                'disponible' => '1',
            ],
            'est_modification' => false,
            'produit' => null,
        ]);

        self::assertStringContainsString(
            'action="/gestionnaire/produits/ajouter"',
            $add
        );

        $produit = [
            'id' => 4,
            'nom' => 'Album',
            'description' => 'Description',
            'categorie_produit_id' => 1,
            'prix_ariary' => 85000,
            'stock' => 10,
            'image' => null,
            'actif' => 1,
            'disponible' => 1,
            'categorie_nom' => 'Albums photo',
            'date_creation' => '2026-12-11',
        ];

        $edit = $this->twig->render('gestionnaire/produits/formulaire.twig', $this->base + [
            'base_path' => 'gestionnaire/produits',
            'valeurs' => [
                'nom' => 'Album',
                'description' => 'Description',
                'categorie_produit_id' => 1,
                'prix_ariary' => 85000,
                'stock_initial' => '',
                'supprimer_image' => '',
                'disponible' => '1',
            ],
            'est_modification' => true,
            'produit' => $produit,
        ]);

        self::assertStringContainsString(
            'action="/gestionnaire/produits/4/modifier"',
            $edit
        );

        $delete = $this->twig->render('gestionnaire/produits/supprimer.twig', $this->base + [
            'base_path' => 'gestionnaire/produits',
            'produit' => $produit,
        ]);

        self::assertStringContainsString(
            'action="/gestionnaire/produits/4/supprimer"',
            $delete
        );
        $this->assertNoProtocolRelativeUrlOrScript($add . $edit . $delete);
    }

    public function testPriceStockAndOrderFormsUseSingleSlashActions(): void
    {
        $produit = [
            'id' => 4,
            'nom' => 'Album',
            'prix_ariary' => 85000,
            'stock' => 10,
            'categorie_nom' => 'Albums photo',
        ];

        $prix = $this->twig->render('gestionnaire/prix/formulaire.twig', $this->base + [
            'base_path' => 'gestionnaire/prix',
            'produit' => $produit,
            'prix' => '90000',
            'commentaire' => '',
            'prix_recents' => [],
        ]);

        self::assertStringContainsString('action="/gestionnaire/prix/4"', $prix);

        $stock = $this->twig->render('gestionnaire/stocks/formulaire.twig', $this->base + [
            'base_path' => 'gestionnaire/stocks',
            'produit' => $produit,
            'seuil_stock' => 5,
            'type' => 'sortie',
            'quantite' => '2',
            'motif' => '',
        ]);

        self::assertStringContainsString(
            'action="/gestionnaire/stocks/4/sortie"',
            $stock
        );

        $lignes = [];
        for ($index = 0; $index < 8; $index++) {
            $lignes[$index] = ['produit_id' => 0, 'quantite' => 0];
        }

        $commande = $this->twig->render('gestionnaire/commandes/formulaire.twig', $this->base + [
            'base_path' => 'gestionnaire/commandes',
            'valeurs' => ['client_id' => 1, 'adresse_livraison' => 'Antananarivo'],
            'nombre_lignes' => 8,
            'lignes' => $lignes,
        ]);

        self::assertStringContainsString(
            'action="/gestionnaire/commandes/ajouter"',
            $commande
        );

        $annulation = $this->twig->render('gestionnaire/commandes/annuler.twig', $this->base + [
            'base_path' => 'gestionnaire/commandes',
            'commande' => [
                'id' => 12,
                'reference' => 'CMD-012',
                'client_prenom' => 'Aina',
                'client_nom' => 'Rakoto',
                'statut' => 'validated',
                'montant_total' => 170000,
            ],
        ]);

        self::assertStringContainsString(
            'action="/gestionnaire/commandes/12/annuler"',
            $annulation
        );
        $this->assertNoProtocolRelativeUrlOrScript($prix . $stock . $commande . $annulation);
    }

    public function testManagerTemplatesDoNotContainJavaScript(): void
    {
        $directories = [
            'clients',
            'produits',
            'prix',
            'stocks',
            'commandes',
            'historique',
        ];

        foreach ($directories as $directory) {
            $files = glob(
                dirname(__DIR__, 2) . '/app/views/gestionnaire/' . $directory . '/*.twig'
            );
            self::assertNotFalse($files);
            self::assertNotSame([], $files);

            foreach ($files as $file) {
                $content = file_get_contents($file);
                self::assertNotFalse($content);
                self::assertStringNotContainsString('<script', strtolower($content), $file);
                self::assertStringNotContainsString('javascript:', strtolower($content), $file);
            }
        }
    }

    public function testFormTokenCanOnlyBeConsumedOnce(): void
    {
        $session = new Session([
            'test_mode' => true,
            'start_session' => false,
            'save_path' => sys_get_temp_dir() . '/my_memories_test_sessions',
        ]);

        $tokens = new FormToken($session);
        $token = $tokens->generate('client_ajouter');

        self::assertNotSame('', $token);
        self::assertTrue($tokens->isValid('client_ajouter', $token));
        self::assertFalse($tokens->isValid('client_modifier_1', $token));
        self::assertTrue($tokens->consume('client_ajouter', $token));
        self::assertFalse($tokens->consume('client_ajouter', $token));
        self::assertFalse($tokens->isValid('client_ajouter', $token));
    }

    public function testAllManagerListsAndDetailsRenderWithoutErrors(): void
    {
        $pagination = [
            'page' => 1,
            'nombre_pages' => 1,
            'total' => 1,
            'liens_pages' => [['number' => 1, 'query' => 'page=1']],
            'lien_precedent' => null,
            'lien_suivant' => null,
        ];

        $produit = [
            'id' => 4,
            'nom' => 'Album photo cuir',
            'description' => 'Album relié en cuir',
            'categorie_produit_id' => 1,
            'prix_ariary' => 85000,
            'stock' => 10,
            'image' => null,
            'actif' => 1,
            'disponible' => 1,
            'categorie_nom' => 'Albums photo',
            'date_creation' => '2026-12-11',
            'date_modification' => null,
            'deleted_at' => null,
        ];

        $client = [
            'id' => 1,
            'nom' => 'Rakoto',
            'prenom' => 'Aina',
            'email' => 'aina.rakoto@example.com',
            'telephone' => '0340000000',
            'adresse' => 'Lot II M 12',
            'ville' => 'Antananarivo',
            'notes' => null,
            'date_creation' => '2026-12-11',
            'date_modification' => null,
            'nombre_commandes' => 1,
            'commandes_en_cours' => 1,
        ];

        $commande = [
            'id' => 12,
            'reference' => 'CMD-012',
            'client_id' => 1,
            'utilisateur_id' => 1,
            'date_commande' => '2026-12-11',
            'date_modification' => null,
            'montant_total' => 170000,
            'statut' => 'validated',
            'adresse_livraison' => 'Lot II M 12',
            'client_nom' => 'Rakoto',
            'client_prenom' => 'Aina',
            'client_email' => 'aina.rakoto@example.com',
            'client_telephone' => '0340000000',
            'auteur_nom' => 'Test',
            'auteur_prenom' => 'Manager',
            'nombre_lignes' => 1,
        ];

        $mouvement = [
            'id' => 1,
            'produit_id' => 4,
            'type' => 'sortie',
            'quantite' => 2,
            'stock_avant' => 10,
            'stock_apres' => 8,
            'motif' => 'Validation',
            'commande_id' => 12,
            'commande_reference' => 'CMD-012',
            'utilisateur_id' => 1,
            'utilisateur_nom' => 'Test',
            'utilisateur_prenom' => 'Manager',
            'date_mouvement' => '2026-12-11',
            'produit_nom' => 'Album photo cuir',
        ];

        $prixHistorique = [
            'id' => 1,
            'produit_id' => 4,
            'ancien_prix_ariary' => null,
            'nouveau_prix_ariary' => 85000,
            'produit_nom' => 'Album photo cuir',
            'utilisateur_nom' => 'Test',
            'utilisateur_prenom' => 'Manager',
            'date_changement' => '2026-12-11',
            'commentaire' => 'Prix initial',
        ];

        $historique = [
            'id' => 1,
            'commande_id' => 12,
            'commande_reference' => 'CMD-012',
            'client_nom' => 'Rakoto',
            'client_prenom' => 'Aina',
            'statut_precedent' => 'draft',
            'statut_nouveau' => 'validated',
            'utilisateur_nom' => 'Test',
            'utilisateur_prenom' => 'Manager',
            'date_changement' => '2026-12-11',
            'commentaire' => 'Commande validée',
        ];

        $renders = [
            'gestionnaire/clients/index.twig' => $pagination + [
                'base_path' => 'gestionnaire/clients',
                'clients' => [$client],
                'recherche' => '',
                'tri' => 'nom_asc',
                'filtre' => 'tous',
                'par_page' => 10,
            ],
            'gestionnaire/clients/detail.twig' => [
                'base_path' => 'gestionnaire/clients',
                'client' => $client,
                'commandes' => [$commande],
                'statuts' => ['validated' => 'Validée'],
            ],
            'gestionnaire/produits/index.twig' => $pagination + [
                'base_path' => 'gestionnaire/produits',
                'produits' => [$produit],
                'seuil_stock' => 5,
                'alertes' => ['rupture' => 0, 'faible' => 0],
                'recherche' => '',
                'categorie' => 0,
                'disponibilite' => '',
                'actif' => '',
                'stock_filtre' => '',
                'tri' => 'nom_asc',
                'par_page' => 10,
            ],
            'gestionnaire/produits/detail.twig' => [
                'base_path' => 'gestionnaire/produits',
                'produit' => $produit,
                'prix_historique' => [$prixHistorique],
                'stock_mouvements' => [$mouvement],
                'seuil_stock' => 5,
            ],
            'gestionnaire/prix/index.twig' => $pagination + [
                'base_path' => 'gestionnaire/prix',
                'produits' => [$produit],
                'recherche' => '',
                'categorie' => 0,
                'tri' => 'nom_asc',
                'par_page' => 10,
            ],
            'gestionnaire/prix/historique.twig' => $pagination + [
                'base_path' => 'gestionnaire/prix',
                'historique' => [$prixHistorique],
                'produits' => [$produit],
                'recherche' => '',
                'produit_id' => 0,
                'par_page' => 10,
            ],
            'gestionnaire/prix/historique-produit.twig' => $pagination + [
                'base_path' => 'gestionnaire/prix',
                'produit' => $produit,
                'historique' => [$prixHistorique],
                'par_page' => 10,
            ],
            'gestionnaire/stocks/index.twig' => $pagination + [
                'base_path' => 'gestionnaire/stocks',
                'produits' => [$produit],
                'seuil_stock' => 5,
                'alertes' => ['rupture' => 0, 'faible' => 0],
                'recherche' => '',
                'categorie' => 0,
                'stock_filtre' => '',
                'tri' => 'stock_asc',
                'par_page' => 10,
            ],
            'gestionnaire/stocks/historique-produit.twig' => $pagination + [
                'base_path' => 'gestionnaire/stocks',
                'produit' => $produit,
                'mouvements' => [$mouvement],
                'type' => '',
                'par_page' => 10,
                'seuil_stock' => 5,
            ],
            'gestionnaire/stocks/mouvements.twig' => $pagination + [
                'base_path' => 'gestionnaire/stocks',
                'mouvements' => [$mouvement],
                'produits' => [$produit],
                'recherche' => '',
                'produit_id' => 0,
                'type' => '',
                'par_page' => 10,
            ],
            'gestionnaire/commandes/index.twig' => $pagination + [
                'base_path' => 'gestionnaire/commandes',
                'commandes' => [$commande],
                'statuts' => ['validated' => 'Validée'],
                'recherche' => '',
                'statut' => '',
                'client_id' => 0,
                'tri' => 'date_desc',
                'par_page' => 10,
            ],
            'gestionnaire/commandes/detail.twig' => [
                'base_path' => 'gestionnaire/commandes',
                'commande' => $commande,
                'lignes' => [[
                    'produit_nom' => 'Album photo cuir',
                    'produit_deleted_at' => null,
                    'prix_unitaire_ariary' => 85000,
                    'quantite' => 2,
                    'sous_total' => 170000,
                ]],
                'historique' => [$historique],
                'statuts' => ['draft' => 'Brouillon', 'validated' => 'Validée'],
            ],
            'gestionnaire/historique/index.twig' => $pagination + [
                'base_path' => 'gestionnaire/historique',
                'historique' => [$historique],
                'statuts' => ['validated' => 'Validée'],
                'recherche' => '',
                'statut' => '',
                'client_id' => 0,
                'par_page' => 10,
            ],
        ];

        foreach ($renders as $view => $data) {
            $html = $this->twig->render($view, array_merge($this->base, $data));
            self::assertNotSame('', trim($html), $view);
            $this->assertNoProtocolRelativeUrlOrScript($html);
        }
    }

    public function testOrderDetailShowsThePersonalizationChosenByTheCustomer(): void
    {
        $html = $this->twig->render('gestionnaire/commandes/detail.twig', $this->base + [
            'base_path' => 'gestionnaire/commandes',
            'commande' => [
                'id' => 1,
                'reference' => 'CMD-20261213-00000001',
                'statut' => 'draft',
                'statut_label' => 'Brouillon',
                'montant_total' => 20000,
                'adresse_livraison' => 'Lot 12 Bis, Antananarivo',
                'date_commande' => '2026-12-13 16:17:27',
                'client_prenom' => 'Parcours',
                'client_nom' => 'Testeur',
                'client_email' => 'parcours.complet@example.test',
                'client_telephone' => null,
            ],
            'lignes' => [[
                'produit_nom' => 'Album photo cuir',
                'produit_deleted_at' => null,
                'prix_unitaire_ariary' => 10000,
                'quantite' => 2,
                'sous_total' => 20000,
                'souvenirs' => [
                    ['titre' => 'Voyage à Nosy Be'],
                ],
            ]],
            'historique' => [],
            'statuts' => ['draft' => 'Brouillon'],
        ]);

        self::assertStringContainsString('Voyage à Nosy Be', $html);
        self::assertStringContainsString('Personnalisation', $html);
    }

    private function assertNoProtocolRelativeUrlOrScript(string $html): void
    {
        self::assertStringNotContainsString('action="//', $html);
        self::assertStringNotContainsString('href="//', $html);
        self::assertStringNotContainsString('<script', strtolower($html));
    }
}
