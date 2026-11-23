=== Yaab: Plan de taggage, Analytics, Heatmap & Entonnoirs ===
Contributors: paniz
Tags: tracking plan, tag manager, analytics, heatmap, funnels
Requires at least: 5.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Plan de taggage sans code pour WordPress : Yaab scanne votre page, vous choisissez quoi suivre. Analytics, heatmap et entonnoirs inclus.

== Description ==

[Yaab](https://yaab.fr) est un outil d'analytics simple, construit autour d'un **plan de taggage sans code** : Yaab scanne vos pages, vous choisissez les boutons, formulaires et liens à suivre, et Yaab s'occupe du taggage. Il vous montre aussi combien de personnes visitent votre site, d'où elles viennent, où elles bloquent et si elles deviennent clientes. Cette extension relie votre site WordPress à Yaab, sans modifier votre thème ni coller de code.

**Ce que vous obtenez avec Yaab**

* **Plan de taggage, sans code** : Yaab scanne votre page, vous choisissez les boutons, formulaires et liens à suivre, et il met le taggage en place pour vous. Pas de gestionnaire de balises, pas de développeur. [Voir comment](https://yaab.fr/plan-de-taggage).
* **Visiteurs et pages** : combien de personnes visitent votre site, quelles pages elles lisent, d'où elles viennent (recherche, réseaux sociaux, accès direct, autres sites).
* **Suivi des clics** : voyez quels boutons et quels liens sont cliqués, et ce que chacun rapporte.
* **Heatmap** : voyez où vos visiteurs cliquent et jusqu'où ils font défiler chaque page.
* **Entonnoirs** : suivez un parcours (par exemple fiche produit, panier, commande) et repérez l'étape où vos visiteurs partent.
* **Vie privée** : consultez la [politique de confidentialité](https://yaab.fr/confidentialite) pour savoir ce qui est collecté et pendant combien de temps.
* **Offre gratuite disponible** : [voir les offres](https://yaab.fr/tarifs).

**Ce que l'extension ajoute à WordPress**

* Un menu **Yaab** dans l'administration WordPress et un raccourci **Yaab** dans la barre d'administration du haut, qui ouvrent votre dashboard Yaab en un clic (plan de taggage, statistiques, clics, heatmap, entonnoirs).
* Une page de connexion qui indique si le suivi est actif.
* Le script de suivi, ajouté à chaque page de votre site dès que vous saisissez votre code de suivi et l'adresse du collecteur. Si vous téléchargez l'extension depuis votre dashboard Yaab, les deux sont déjà remplis.
* Un texte proposé pour la politique de confidentialité de votre site (Réglages > Confidentialité).
* Interface en anglais et en français.

Un compte Yaab est nécessaire. Rien n'est ajouté à votre site tant que vous n'avez pas saisi votre code de suivi et l'adresse du collecteur dans les réglages de l'extension.

== Installation ==

1. Installez et activez l'extension (ou téléversez le ZIP téléchargé depuis votre dashboard Yaab, déjà configuré pour votre site).
2. Ouvrez le menu **Yaab** dans l'administration WordPress.
3. Si les champs sont vides, saisissez le code de suivi et l'adresse du collecteur affichés dans votre dashboard Yaab, puis enregistrez.
4. Utilisez le bouton **Ouvrir mon dashboard Yaab** pour voir vos statistiques.

== Frequently Asked Questions ==

= Ai-je besoin d'un compte Yaab ? =

Oui. Le code de suivi et l'adresse du collecteur viennent de votre dashboard Yaab. Une offre gratuite existe.

= Où voir mes statistiques ? =

Sur yaab.fr, dans votre dashboard Yaab. Le menu Yaab de WordPress et le raccourci de la barre d'administration l'ouvrent dans un nouvel onglet.

= L'extension contient-elle des clés d'API ? =

Non. Elle enregistre seulement votre code de suivi public et l'adresse de votre collecteur.

= Comment couper le suivi ? =

Videz le champ du code de suivi et enregistrez, ou désactivez l'extension.

= L'extension existe-t-elle en français ? =

Oui. La traduction française est fournie et s'applique automatiquement quand WordPress est en français.

== External services ==

Cette extension se connecte à Yaab, un service d'analytics tiers exploité par l'auteur de l'extension. Il est nécessaire pour mesurer l'audience de votre site.

Une fois l'extension configurée, le navigateur de chaque visiteur charge un script depuis [yaab.fr](https://yaab.fr) et envoie des données de visite à l'adresse du collecteur que vous avez saisie (une adresse yaab.fr, par exemple t.yaab.fr), sur chaque page du site public.

Les données envoyées sont : les pages vues, la source du trafic, les clics sur les éléments suivis, le type d'appareil, le navigateur, la langue, la localisation approximative (pays, région, ville) et des identifiants pseudonymes de visiteur et de session. Ces identifiants sont conservés dans le navigateur du visiteur (localStorage).

Si vous activez le bandeau de cookies dans votre dashboard Yaab, le serveur WordPress demande aussi à votre collecteur, au plus une fois toutes les 10 minutes, si le bandeau est activé (une requête en lecture seule vers `/api/site-config`, qui ne contient que votre code de suivi public et l'adresse de votre site). Quand le bandeau est activé, la page charge aussi un petit script depuis [yaab.fr](https://yaab.fr) (`guard.js`) qui retient les scripts tiers jusqu'à l'accord du visiteur. Cette requête n'envoie aucune donnée de visiteur.

Le menu, le raccourci de la barre d'administration et les boutons de l'extension ne contiennent que des liens vers [yaab.fr](https://yaab.fr) : l'extension n'envoie rien à Yaab depuis l'administration.

* Service : [yaab.fr](https://yaab.fr)
* Conditions d'utilisation : [yaab.fr/cgv](https://yaab.fr/cgv)
* Politique de confidentialité : [yaab.fr/confidentialite](https://yaab.fr/confidentialite)

== Screenshots ==

1. Le menu Yaab dans WordPress : page de connexion avec des liens directs vers votre plan de taggage, vos statistiques, vos clics, votre heatmap et vos entonnoirs.

== Changelog ==

= 1.2.0 =
* Bandeau de cookies : quand il est activé dans Yaab, les scripts de services tiers (Google Tag Manager, Analytics, Clarity, Hotjar, pixels publicitaires, widgets de réseaux sociaux) ne se lancent qu'après l'accord du visiteur.
* Le script de protection se charge en premier dans le `<head>`, les balises `<script src>` des services connus sont réécrites automatiquement. Rien à régler.

= 1.1.4 =
* Les visites des administrateurs connectés ne sont plus comptées.

= 1.1.3 =
* Titre de l'extension en français : « Plan de taggage, Analytics, Heatmap & Entonnoirs ».

= 1.1.2 =
* Le plan de taggage passe en premier dans le nom, la description, le menu et les captures d'écran.
* Nouvelle première capture d'écran qui montre l'extension dans WordPress.
* Le lien « Studio de suivi » s'appelle désormais « Plan de taggage ».

= 1.1.1 =
* Nom et description de l'extension plus clairs (analytics, heatmap, entonnoirs, plan de taggage).
* Ajout de captures d'écran ; les liens du readme sont maintenant cliquables.

= 1.1.0 =
* Nouveau : menu « Yaab » dans l'administration WordPress, avec des liens directs vers votre dashboard Yaab (plan de taggage, statistiques, clics, heatmap, entonnoirs).
* Nouveau : raccourci « Yaab » dans la barre d'administration et lien « Ouvrir Yaab » dans la liste des extensions.
* Nouveau : état de la connexion sur la page de réglages.
* Nouveau : texte proposé pour la politique de confidentialité.
* Nouveau : traduction française fournie ; tous les textes sont désormais traduisibles.
* La page de réglages passe de Réglages > Yaab Analytics au nouveau menu Yaab.

= 1.0.0 =
* Première version publique.

== Upgrade Notice ==

= 1.1.4 =
Vos propres visites d'administrateur ne faussent plus les statistiques. Vos réglages ne changent pas.

= 1.1.3 =
Nouveau titre en français. Vos réglages ne changent pas.

= 1.1.2 =
Plan de taggage mis en avant dans le menu et sur la page de l'extension. Vos réglages ne changent pas.

= 1.1.1 =
Nouveau nom et nouvelle description, captures d'écran. Vos réglages ne changent pas.

= 1.1.0 =
Ajoute un menu Yaab avec un accès direct à votre dashboard. Vos réglages sont conservés.
