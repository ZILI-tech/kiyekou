{{-- Textes écrits par le JavaScript (resources/js/app.js, fonction t), traduits pour la langue choisie. --}}
@if (app()->getLocale() !== \App\Models\Langue::SOURCE)
    @php
        $textesJs = [
            'Recherche de votre position…' => __('Recherche de votre position…'),
            'Position introuvable : le panier sera composé avec les moins chers.' => __('Position introuvable : le panier sera composé avec les moins chers.'),
            "La position n'est disponible qu'en HTTPS ou sur un téléphone récent." => __("La position n'est disponible qu'en HTTPS ou sur un téléphone récent."),
            'Position refusée ou introuvable : les résultats restent triés par prix.' => __('Position refusée ou introuvable : les résultats restent triés par prix.'),
            'Code copié' => __('Code copié'),
            'Copiez le code :' => __('Copiez le code :'),
            ':quantite de :produit' => __(':quantite de :produit'),
            'Voir la fiche' => __('Voir la fiche'),
            'Épingle déplacée à la main.' => __('Épingle déplacée à la main.'),
            'Emplacement placé sur le plan.' => __('Emplacement placé sur le plan.'),
            "Le GPS du téléphone n'est disponible qu'en HTTPS. Touchez le plan pour placer l'épingle." => __("Le GPS du téléphone n'est disponible qu'en HTTPS. Touchez le plan pour placer l'épingle."),
            'Recherche de la position…' => __('Recherche de la position…'),
            "Position trouvée à :precision m près : réessayez à découvert, ou déplacez l'épingle." => __("Position trouvée à :precision m près : réessayez à découvert, ou déplacez l'épingle."),
            'Position trouvée à :precision m près.' => __('Position trouvée à :precision m près.'),
            "Autorisez l'accès à la position, ou touchez le plan pour placer l'épingle." => __("Autorisez l'accès à la position, ou touchez le plan pour placer l'épingle."),
            "Position introuvable : touchez le plan pour placer l'épingle." => __("Position introuvable : touchez le plan pour placer l'épingle."),
            "La caméra ne fonctionne qu'en HTTPS. Saisissez le code de la commande ci-dessous." => __("La caméra ne fonctionne qu'en HTTPS. Saisissez le code de la commande ci-dessous."),
            'Aucune caméra trouvée : saisissez le code de la commande ci-dessous.' => __('Aucune caméra trouvée : saisissez le code de la commande ci-dessous.'),
            "Ce QR code n'est pas un code de commande KIYèKOU." => __("Ce QR code n'est pas un code de commande KIYèKOU."),
            'Placez le QR code du client dans le cadre.' => __('Placez le QR code du client dans le cadre.'),
            'Accès à la caméra refusé : autorisez-le dans le navigateur, ou saisissez le code ci-dessous.' => __('Accès à la caméra refusé : autorisez-le dans le navigateur, ou saisissez le code ci-dessous.'),
        ];
    @endphp
    <script>window.KIYEKOU_TEXTES = {{ Js::from($textesJs) }};</script>
@endif
