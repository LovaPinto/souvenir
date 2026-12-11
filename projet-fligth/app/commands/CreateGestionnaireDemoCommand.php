<?php

declare(strict_types=1);

namespace App\Command;

use App\Model\UtilisateurModel;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use App\Utils\Env;
use flight\commands\AbstractBaseCommand;
use InvalidArgumentException;
use PDOException;
use RuntimeException;

class CreateGestionnaireDemoCommand extends AbstractBaseCommand
{
    /**
     * @param array<string,mixed> $config
     */
    public function __construct(array $config)
    {
        parent::__construct(
            'create-gestionnaire-demo',
            'Create a manager account through secure interactive prompts',
            $config
        );
    }

    public function execute(): void
    {
        $io = $this->io();
        $projectRoot = getcwd();
        if ($projectRoot === false) {
            $io->error('Impossible de déterminer le dossier du projet.', true);
            return;
        }

        try {
            $config = $this->loadAppConfig($projectRoot);
            $db = DatabaseFactory::create($config);
            $utilisateurModel = new UtilisateurModel($db);
            if (!$utilisateurModel->roleExiste(UtilisateurModel::ROLE_GESTIONNAIRE)) {
                $io->error(
                    'Le rôle GESTIONNAIRE est absent. Appliquez d’abord les migrations.',
                    true
                );
                return;
            }
        } catch (PDOException $exception) {
            $io->error($exception->getMessage(), true);
            return;
        } catch (InvalidArgumentException $exception) {
            $io->error($exception->getMessage(), true);
            return;
        } catch (RuntimeException $exception) {
            $io->error($exception->getMessage(), true);
            return;
        }

        $nom = trim((string) $io->prompt('Nom'));
        $prenom = trim((string) $io->prompt('Prénom'));
        $email = strtolower(trim((string) $io->prompt('Adresse e-mail')));

        if ($nom === '' || $prenom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $io->error('Veuillez fournir un nom, un prénom et une adresse e-mail valides.', true);
            return;
        }

        try {
            if ($utilisateurModel->emailExiste($email)) {
                $io->error(
                    'Cette adresse e-mail existe déjà. Aucun compte n’a été modifié.',
                    true
                );
                return;
            }
        } catch (PDOException $exception) {
            $io->error($exception->getMessage(), true);
            return;
        } catch (RuntimeException $exception) {
            $io->error($exception->getMessage(), true);
            return;
        }

        $motDePasse = $io->promptHidden(
            'Mot de passe (12 caractères minimum)',
            static function ($value): string {
                if (!is_string($value) || strlen($value) < 12) {
                    throw new InvalidArgumentException(
                        'Le mot de passe doit contenir au moins 12 caractères.'
                    );
                }

                return $value;
            }
        );
        $confirmation = $io->promptHidden('Confirmer le mot de passe');

        if (!is_string($motDePasse) || !is_string($confirmation)
            || !hash_equals($motDePasse, $confirmation)
        ) {
            $io->error('Les mots de passe ne correspondent pas.', true);
            return;
        }

        $motDePasseHash = password_hash($motDePasse, PASSWORD_DEFAULT);
        if (!is_string($motDePasseHash)) {
            $io->error('Le hachage du mot de passe a échoué.', true);
            return;
        }

        try {
            $utilisateurModel->creerGestionnaire(
                $nom,
                $prenom,
                $email,
                $motDePasseHash
            );
        } catch (\DomainException $exception) {
            $io->error($exception->getMessage(), true);
            return;
        } catch (PDOException $exception) {
            $io->error(
                'La création du compte a échoué : ' . $exception->getMessage(),
                true
            );
            return;
        } catch (RuntimeException $exception) {
            $io->error($exception->getMessage(), true);
            return;
        }

        $io->ok('Compte gestionnaire créé pour ' . $email . '.', true);
    }

    private function loadAppConfig(string $projectRoot): Config
    {
        Env::load($projectRoot . DIRECTORY_SEPARATOR . '.env');

        $configFile = $projectRoot . DIRECTORY_SEPARATOR . 'app'
            . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';
        if (!is_file($configFile)) {
            throw new RuntimeException(
                'app/config/config.php not found. Copy config_sample.php first.'
            );
        }

        $fileConfig = require $configFile;
        if (!is_array($fileConfig)) {
            throw new RuntimeException('config.php must return an array.');
        }

        return new Config(Config::mergeEnv($fileConfig, $_ENV));
    }
}
