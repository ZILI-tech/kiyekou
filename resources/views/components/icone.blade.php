@props(['nom', 'taille' => 22])
<svg {{ $attributes->merge(['class' => 'shrink-0']) }} width="{{ $taille }}" height="{{ $taille }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
@switch($nom)
    @case('accueil')<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/>@break
    @case('categories')<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>@break
    @case('plan')<path d="M12 21s-6.5-5.8-6.5-11a6.5 6.5 0 1 1 13 0c0 5.2-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.4"/>@break
    @case('compte')<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5a7.5 7.5 0 0 1 15 0"/>@break
    @case('chercher')<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>@break
    @case('cloche')<path d="M6 16.5V11a6 6 0 1 1 12 0v5.5l1.5 2h-15z"/><path d="M10 20.5a2 2 0 0 0 4 0"/>@break
    @case('scanner')<path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3"/><path d="M7.5 12h9"/>@break
    @case('commandes')<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6M9 16h3"/>@break
    @case('marchandises')<path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/>@break
    @case('plus')<path d="M12 5v14M5 12h14"/>@break
    @case('moins')<path d="M5 12h14"/>@break
    @case('statistiques')<path d="M5 20V11M12 20V5M19 20v-6M3 20h18"/>@break
    @case('ventes')<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6.5 9.5h.01M17.5 14.5h.01"/>@break
    @case('boutique')<path d="M4 9.5 5.5 4h13L20 9.5"/><path d="M4 9.5a2.7 2.7 0 0 0 5.3 0 2.7 2.7 0 0 0 5.4 0 2.7 2.7 0 0 0 5.3 0"/><path d="M5.5 11.5V20h13v-8.5"/>@break
    @case('telephone')<path d="M5 3.5h3.5l1.8 4.5-2.3 1.4a11 11 0 0 0 4.6 4.6l1.4-2.3 4.5 1.8V18a2.5 2.5 0 0 1-2.5 2.5A15.5 15.5 0 0 1 2.5 6 2.5 2.5 0 0 1 5 3.5z"/>@break
    @case('message')<path d="M4 20l1.3-3.9A8 8 0 1 1 8 19z"/>@break
    @case('itineraire')<path d="m3 11 18-8-8 18-2-8z"/>@break
    @case('sortie')<path d="M15 4h3a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-3"/><path d="M10 16l4-4-4-4M14 12H4"/>@break
    @case('menu')<path d="M4 7h16M4 12h16M4 17h16"/>@break
    @case('fleche-gauche')<path d="M15 5l-7 7 7 7"/>@break
    @case('fleche-droite')<path d="m9 5 7 7-7 7"/>@break
    @case('liste')<path d="M9 6h11M9 12h11M9 18h11M4.5 6h.01M4.5 12h.01M4.5 18h.01"/>@break
    @case('valider')<path d="m5 12.5 4.5 4.5L19 7"/>@break
    @case('croix')<path d="M6 6l12 12M18 6 6 18"/>@break
    @case('telecharger')<path d="M12 4v11M7 10.5l5 5 5-5M5 20h14"/>@break
    @case('copier')<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3"/>@break
    @case('comptes')<circle cx="9" cy="8" r="3.5"/><path d="M3 20a6 6 0 0 1 12 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5a6 6 0 0 1 3 5.5"/>@break
    @case('reglages')<circle cx="12" cy="12" r="3"/><path d="M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3M5.3 5.3l2.1 2.1M16.6 16.6l2.1 2.1M5.3 18.7l2.1-2.1M16.6 7.4l2.1-2.1"/>@break
    @case('journal')<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>@break
    @case('export')<path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z"/><path d="M14 3v5h5M12 11v6M9.5 14.5 12 17l2.5-2.5"/>@break
    @case('carte')<path d="m3 6 6-2.5 6 2.5 6-2.5v14.5L15 21l-6-2.5L3 21z"/><path d="M9 3.5v15M15 6v15"/>@break
    @case('tableau')<rect x="3.5" y="3.5" width="7" height="9" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="5" rx="1.5"/><rect x="13.5" y="11.5" width="7" height="9" rx="1.5"/><rect x="3.5" y="15.5" width="7" height="5" rx="1.5"/>@break
    @case('validations')<circle cx="9" cy="8" r="3.5"/><path d="M3 20a6 6 0 0 1 12 0"/><path d="m15.5 11 2 2 4-4"/>@break
    @case('recensement')<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M9 10h6M9 14h6M9 18h3"/>@break
    @case('position')<circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="2"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/>@break
    @case('modifier')<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>@break
    @case('poubelle')<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>@break
    @case('partager')<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="m8.2 10.8 7.6-3.6M8.2 13.2l7.6 3.6"/>@break
    @case('budget')<path d="M4 7.5A2.5 2.5 0 0 1 6.5 5H18v3"/><path d="M4 7.5V17a2 2 0 0 0 2 2h13a1 1 0 0 0 1-1v-3"/><path d="M4 7.5A2.5 2.5 0 0 0 6.5 10H19a1 1 0 0 1 1 1v4h-4a2 2 0 0 1 0-4h4"/>@break
    @case('panier')<path d="M3.5 9h17l-1.6 9.2a2 2 0 0 1-2 1.8H7.1a2 2 0 0 1-2-1.8z"/><path d="m8.5 9 3.5-5.5L15.5 9"/><path d="M9.5 13v3.5M14.5 13v3.5"/>@break
    @case('alerte')<path d="M12 4 2.8 19.5h18.4z"/><path d="M12 10v4.5M12 17.2h.01"/>@break
    @case('imprimer')<path d="M7 9V3.5h10V9"/><rect x="3.5" y="9" width="17" height="7.5" rx="1.5"/><path d="M7 14h10v6.5H7z"/>@break
    @case('drapeau')<path d="M5 21V4"/><path d="M5 4.5h11l-2 4 2 4H5"/>@break
    @case('sms')<rect x="3.5" y="4.5" width="17" height="12" rx="2"/><path d="M8 20.5l3.5-4M8 9.5h8M8 12.5h5"/>@break
    @case('points')<circle cx="5" cy="12" r="1.2"/><circle cx="12" cy="12" r="1.2"/><circle cx="19" cy="12" r="1.2"/>@break
    @case('annonce')<path d="M4 10v4a1 1 0 0 0 1 1h2l5 4V5L7 9H5a1 1 0 0 0-1 1z"/><path d="M16 8.5a4.5 4.5 0 0 1 0 7"/><path d="M18.5 6a8 8 0 0 1 0 12"/>@break
    @case('prix')<path d="M4 19.5h16"/><path d="m5 15 4.5-4.5 3.5 3 6-6.5"/><path d="M15 7h4v4"/>@break
    @case('paiement')<rect x="6" y="2.5" width="12" height="19" rx="2.5"/><path d="M10 18.5h4"/><path d="M12 7.5v6M9.8 9.2c0-.8.9-1.4 2.2-1.4s2.2.6 2.2 1.4-1 1.2-2.2 1.4-2.2.7-2.2 1.5.9 1.4 2.2 1.4 2.2-.6 2.2-1.4"/>@break
    @case('solde')<ellipse cx="9" cy="7" rx="5.5" ry="2.5"/><path d="M3.5 7v4c0 1.4 2.5 2.5 5.5 2.5s5.5-1.1 5.5-2.5V7"/><path d="M3.5 11v4c0 1.4 2.5 2.5 5.5 2.5 1 0 2-.1 2.8-.4"/><circle cx="17" cy="16.5" r="4"/><path d="M17 14.8v3.4"/>@break
    @case('livraison')<circle cx="6" cy="17" r="2.5"/><circle cx="18" cy="17" r="2.5"/><path d="M8.5 17h7M13 17V7.5h3.5l3 4.5v5"/><path d="M2.5 13.5V8h8.5v5.5"/>@break
    @case('langue')<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17"/><path d="M12 3.5c2.5 2.3 3.6 5.2 3.6 8.5s-1.1 6.2-3.6 8.5c-2.5-2.3-3.6-5.2-3.6-8.5s1.1-6.2 3.6-8.5z"/>@break
    @case('hors-ligne')<path d="M7 18.5h9.5a4 4 0 0 0 1-7.9 6 6 0 0 0-9.7-3.4"/><path d="M5.5 9.5A4.5 4.5 0 0 0 7 18.5"/><path d="m3.5 3.5 17 17"/>@break
    @case('cadenas')<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/>@break
    @default<circle cx="12" cy="12" r="8"/>
@endswitch
</svg>
