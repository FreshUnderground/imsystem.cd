<?php
/**
 * Base de connaissances assistant chat IM-SYSTEM
 */

function siteChatNormalize(string $text): string
{
    $text = mb_strtolower(trim($text));
    $text = str_replace(
        ['é', 'è', 'ê', 'ë', 'à', 'â', 'ù', 'û', 'ô', 'î', 'ï', 'ç'],
        ['e', 'e', 'e', 'e', 'a', 'a', 'u', 'u', 'o', 'i', 'i', 'c'],
        $text
    );
    return preg_replace('/\s+/u', ' ', $text) ?? $text;
}

function siteChatDefaultSuggestions(): array
{
    return ['Tarifs', 'Demo gratuite', 'Modules', 'Ecoles', 'Support'];
}

/** @return array{text:string,suggestions:array,link?:string,link_label?:string} */
function siteChatReply(string $message, array $app, ?PDO $db = null): array
{
    $q = siteChatNormalize($message);
    $suggestions = siteChatDefaultSuggestions();

    if ($q === '' || preg_match('/^(bonjour|bonsoir|salut|hello|coucou|bonne)/u', $q)) {
        return [
            'text' => "Bonjour ! Je suis l'assistant IM-SYSTEM par INVESTEE-GROUP. Je peux vous renseigner sur les modules, tarifs, la demo ou le support. Que souhaitez-vous savoir ?",
            'suggestions' => $suggestions,
        ];
    }

    if (preg_match('/\b(merci|thanks|ok|parfait|super)\b/u', $q)) {
        return [
            'text' => "Avec plaisir ! N'hesitez pas si vous avez d'autres questions, ou contactez-nous au " . ($app['contact_phone'] ?? '') . '.',
            'suggestions' => ['WhatsApp', 'Demander un devis'],
        ];
    }

    if (preg_match('/\b(demo|essai|tester|essayer)\b/u', $q)) {
        $tryUrl = function_exists('siteTryAppUrl') ? siteTryAppUrl() : (($app['demo_app_url'] ?? ($app['platform_url'] ?? '#')) . '?demo=1');
        $demoUrl = function_exists('siteRequestDemoUrl') ? siteRequestDemoUrl() : '/demo';
        return [
            'text' => "Essayez IM-SYSTEM en ligne (démo interactive automatique) ou réservez un créneau avec un conseiller INVESTEE-GROUP.",
            'suggestions' => ['Tarifs', 'Modules', 'Support'],
            'link' => $tryUrl,
            'link_label' => 'Essayer l\'application',
            'link_secondary' => $demoUrl,
            'link_secondary_label' => 'Demander une démo',
        ];
    }

    if (preg_match('/\b(tarif|prix|licence|cout|coût|abonnement|mensuel)\b/u', $q)) {
        return [
            'text' => "IM-SYSTEM propose des licences par module et des packs metier (commerce, ecole, hotel...). Les tarifs sont sur la page Tarifs. Notre equipe etablit un devis selon vos sites et modules.",
            'suggestions' => ['Demo gratuite', 'Demander un devis', 'Modules'],
            'link' => '/tarifs#tarifs',
            'link_label' => 'Voir les tarifs',
        ];
    }

    if (preg_match('/\b(module|fonction|fonctionnalite|erp|caisse|stock|compta|ohada)\b/u', $q)) {
        return [
            'text' => "IM-SYSTEM inclut 21+ modules : caisse multi-devises, comptabilite SYSCOHADA, stocks, facturation, depot relais, exportations, ecoles, hotels, salle de fetes, vehicules, production, projets ONG, credits, RH et plus. Tout fonctionne hors ligne avec synchronisation cloud.",
            'suggestions' => ['Ecoles', 'Hotels', 'Demo gratuite'],
            'link' => '/produit#modules',
            'link_label' => 'Voir les modules',
        ];
    }

    if (preg_match('/\b(ecole|scolaire|education|eleve|frais scolaire|bulletin)\b/u', $q)) {
        return [
            'text' => "Le pack Ecole couvre inscriptions, frais scolaires, bulletins, caisse etablissement et multi-campus. Deja deploye chez des reseaux scolaires au Nord-Kivu.",
            'suggestions' => ['Tarifs', 'Demo gratuite', 'Support'],
            'link' => '#cas-usage',
            'link_label' => 'Cas d\'usage ecole',
        ];
    }

    if (preg_match('/\b(hotel|hebergement|chambre|restaurant|folio)\b/u', $q)) {
        return [
            'text' => "Module hotellerie : reservations, planning chambres, POS restaurant, folios et clotures caisse. Adapte aux hotels et residences.",
            'suggestions' => ['Tarifs', 'Demo gratuite'],
            'link' => '#cas-usage',
            'link_label' => 'Cas d\'usage hotel',
        ];
    }

    if (preg_match('/\b(offline|hors ligne|sans internet|connexion|sync)\b/u', $q)) {
        return [
            'text' => "IM-SYSTEM est multi-plateforme et offline-first : PC, Mac, Linux, iPhone et Android. Avec Internet, la sync entre appareils est quasi instantanée ; sans Internet vous continuez à travailler, puis la sync reprend au retour du réseau.",
            'suggestions' => ['Demo gratuite', 'Modules'],
        ];
    }

    if (preg_match('/\b(plateforme|windows|mac|linux|android|iphone|ipad|tablette|smartphone|mobile|multi.?plateforme)\b/u', $q)) {
        return [
            'text' => "IM-SYSTEM tourne sur Windows, macOS, Linux, Android et iPhone/iPad. Opérations et données accessibles depuis un PC, une tablette ou un smartphone, avec sync quasi instantanée entre tous ces appareils.",
            'suggestions' => ['Mode hors ligne', 'Demo gratuite', 'Contact'],
        ];
    }

    if (preg_match('/\b(whatsapp|wa)\b/u', $q)) {
        $wa = 'https://wa.me/' . ($app['whatsapp'] ?? '');
        return [
            'text' => 'Discutez directement avec notre equipe sur WhatsApp au ' . ($app['contact_phone'] ?? '') . '.',
            'suggestions' => ['Tarifs', 'Demander un devis'],
            'link' => $wa,
            'link_label' => 'Ouvrir WhatsApp',
        ];
    }

    if (preg_match('/\b(support|aide|assistance|bug|probleme|installer|formation|deploiement|tuto|tutoriel|video|documentation|doc|manuel|guide)\b/u', $q)) {
        $docs = function_exists('siteDocsUrl') ? siteDocsUrl() : '';
        $tutos = function_exists('siteTutorialsUrl') ? siteTutorialsUrl() : '';
        $text = 'INVESTEE-GROUP assure installation, formation et support dans 7 bureaux RDC. Consultez aussi la section Ressources du site (documentation et tutoriels vidéo).';
        $link = $docs !== '' ? $docs : '#ressources';
        $label = $docs !== '' ? 'Documentation' : 'Voir les ressources';
        if (preg_match('/\b(tuto|tutoriel|video)\b/u', $q) && $tutos !== '') {
            $link = $tutos;
            $label = 'Tutoriels vidéo';
        }
        return [
            'text' => $text . ' Telephone : ' . ($app['contact_phone'] ?? '') . ' — Email : ' . ($app['contact_email'] ?? '') . '.',
            'suggestions' => ['Documentation', 'WhatsApp', 'Demander un devis'],
            'link' => $link,
            'link_label' => $label,
        ];
    }

    if (preg_match('/\b(documentation|docs?|manuel|guide)\b/u', $q)) {
        $docs = function_exists('siteDocsUrl') ? siteDocsUrl() : '#ressources';
        return [
            'text' => 'Consultez la documentation complète IM-SYSTEM sur le site (section Ressources) : démarrage, caisse, stocks, école, hôtel, dépôt relais, sync offline et support. INVESTEE-GROUP assure aussi formation dans 7 bureaux RDC.',
            'suggestions' => ['Tutoriels', 'Support'],
            'link' => $docs !== '' ? $docs : '#ressources',
            'link_label' => 'Ouvrir la documentation',
        ];
    }

    if (preg_match('/\b(devis|contact|commercial|rendez|appel|rappel)\b/u', $q)) {
        return [
            'text' => "Pour un devis personnalise, laissez-nous vos coordonnees via le formulaire ci-dessous ou la section Contact. Precisez votre secteur et le nombre de sites.",
            'suggestions' => ['WhatsApp'],
            'link' => '/#contact',
            'link_label' => 'Formulaire contact',
            'show_lead_form' => true,
        ];
    }

    if (preg_match('/\b(investee|qui|entreprise|butembo)\b/u', $q)) {
        return [
            'text' => 'IM-SYSTEM est edite par INVESTEE-GROUP, societe NTIC basee a Butembo (RDC). Nous developpons et deployons des solutions de gestion depuis 2018.',
            'suggestions' => ['Modules', 'Support'],
            'link' => $app['company_url'] ?? '#',
            'link_label' => 'INVESTEE-GROUP',
        ];
    }

    if ($db) {
        try {
            $rows = $db->query('SELECT question, answer FROM t_site_faq WHERE is_active=1 ORDER BY sort_order LIMIT 30')->fetchAll();
            foreach ($rows as $row) {
                $fq = siteChatNormalize($row['question']);
                if ($fq !== '' && (str_contains($q, $fq) || str_contains($fq, $q) || similar_text($q, $fq) > max(strlen($q), strlen($fq)) * 0.55)) {
                    return [
                        'text' => $row['answer'],
                        'suggestions' => siteChatDefaultSuggestions(),
                    ];
                }
            }
            foreach ($rows as $row) {
                $words = preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                foreach ($words as $w) {
                    if (strlen($w) >= 4 && str_contains(siteChatNormalize($row['question'] . ' ' . $row['answer']), $w)) {
                        return [
                            'text' => $row['answer'],
                            'suggestions' => siteChatDefaultSuggestions(),
                        ];
                    }
                }
            }
        } catch (Throwable $e) {
        }
    }

    return [
        'text' => "Je n'ai pas trouve de reponse precise. Notre equipe peut vous aider au " . ($app['contact_phone'] ?? '') . " ou sur WhatsApp.",
        'suggestions' => ['WhatsApp', 'Demander un devis', 'Tarifs'],
        'show_lead_form' => true,
    ];
}
