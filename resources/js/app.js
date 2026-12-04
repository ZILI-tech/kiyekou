import Alpine from 'alpinejs';
import { t } from './textes';

window.Alpine = Alpine;

const fcfa = (n) => new Intl.NumberFormat('fr-FR').format(Math.round(n)).replace(/[ \s]/g, ' ') + ' F';

/*
 * Commande : quantités des marchandises de la vitrine et lignes libres,
 * avec le total estimé mis à jour en direct (CMD-01, CMD-02).
 */
Alpine.data('commande', (config) => ({
    prix: config.prix,
    quantites: config.quantites,
    libres: config.libres,
    plus(id) {
        this.quantites[id] = Math.round((Number(this.quantites[id] || 0) + 1) * 100) / 100;
    },
    moins(id) {
        this.quantites[id] = Math.max(0, Math.round((Number(this.quantites[id] || 0) - 1) * 100) / 100);
    },
    ajouterLibre() {
        this.libres.push({ designation: '', quantite: 1, unite: '' });
        this.$nextTick(() => {
            const champs = this.$root.querySelectorAll('[data-libre-designation]');
            champs[champs.length - 1]?.focus();
        });
    },
    retirerLibre(index) {
        this.libres.splice(index, 1);
    },
    get total() {
        return Object.entries(this.quantites).reduce((somme, [id, q]) => somme + (Number(q) || 0) * (this.prix[id] || 0), 0);
    },
    get nombre() {
        return (
            Object.values(this.quantites).filter((q) => Number(q) > 0).length +
            this.libres.filter((l) => String(l.designation).trim() !== '').length
        );
    },
    get avecLibres() {
        return this.libres.some((l) => String(l.designation).trim() !== '');
    },
    fcfa,
}));

/* « 2 bols », « 1 tas », « 1,5 kilogramme » : quantité et unité accordées, comme qte_unite() en PHP. */
const qteUnite = (quantite, unite) => {
    const nombre = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(quantite);
    let texte = String(unite || '').trim();
    if (quantite >= 2) {
        texte = texte.replace(/^(\p{L}{3,})(?=\s|$)/u, (mot) => (/[sxz]$/u.test(mot) ? mot : mot + 's'));
    }
    return texte ? `${nombre} ${texte}` : nombre;
};

/*
 * Courbe des prix de première nécessité (DIR-12) : un trait vertical suit le pointeur ou les flèches
 * du clavier et s'accroche à la semaine la plus proche ; la bulle donne moyenne, minimum et maximum.
 */
Alpine.data('courbePrix', (points, largeur) => ({
    points,
    actif: null,
    fcfa,
    point() {
        return this.actif === null ? null : this.points[this.actif];
    },
    dernier() {
        for (let i = this.points.length - 1; i >= 0; i -= 1) {
            if (this.points[i].moyenne !== null) return i;
        }
        return this.points.length - 1;
    },
    survoler(evenement) {
        const cadre = evenement.currentTarget.getBoundingClientRect();
        const x = ((evenement.clientX - cadre.left) / cadre.width) * largeur;
        let proche = 0;
        this.points.forEach((p, i) => {
            if (Math.abs(p.x - x) < Math.abs(this.points[proche].x - x)) proche = i;
        });
        this.actif = proche;
    },
    deplacer(pas) {
        const depart = this.actif ?? this.dernier();
        this.actif = Math.min(this.points.length - 1, Math.max(0, depart + pas));
    },
    position() {
        const p = this.point();
        if (!p) return '';
        const pourcent = (p.x / largeur) * 100;
        return pourcent > 55 ? `right: ${(100 - pourcent + 2).toFixed(1)}%` : `left: ${(pourcent + 2).toFixed(1)}%`;
    },
}));

/*
 * Assistant budget, formulaire : budget, plat ou produit, préférence de proximité.
 * Avec « les plus proches », la position du téléphone est demandée avant l'envoi.
 */
Alpine.data('formulaireBudget', (etat) => ({
    budget: etat.budget,
    plat: etat.plat,
    q: etat.q,
    proche: etat.proche,
    // Nombre de personnes (BUD-08) : celui de la fiche plat tant que le client ne l'a pas changé.
    personnes: etat.personnes || etat.personnesParPlat[etat.plat] || 4,
    personnesParPlat: etat.personnesParPlat,
    personnesChoisies: Boolean(etat.personnes),
    message: '',
    choisirPlat() {
        this.q = '';
        if (!this.personnesChoisies) this.personnes = this.personnesParPlat[this.plat] || 4;
    },
    changerPersonnes(pas) {
        this.personnes = Math.min(50, Math.max(1, Number(this.personnes || 0) + pas));
        this.personnesChoisies = true;
    },
    envoyer(evenement) {
        const formulaire = evenement.target;
        if (!this.proche || this.$refs.lat.value || !navigator.geolocation || !window.isSecureContext) return;
        evenement.preventDefault();
        this.message = t('Recherche de votre position…');
        const continuer = () => formulaire.submit();
        navigator.geolocation.getCurrentPosition(
            (position) => {
                this.$refs.lat.value = position.coords.latitude.toFixed(6);
                this.$refs.lng.value = position.coords.longitude.toFixed(6);
                continuer();
            },
            () => {
                this.message = t('Position introuvable : le panier sera composé avec les moins chers.');
                setTimeout(continuer, 900);
            },
            { enableHighAccuracy: false, timeout: 12000, maximumAge: 300000 },
        );
    },
}));

/*
 * Assistant budget, panier proposé : retirer, changer la quantité ou le vendeur, avec le total
 * et le reste du budget en direct (BUD-06). Les prix viennent du serveur.
 */
Alpine.data('assistant', (config) => ({
    budget: config.budget,
    lignes: config.lignes.map((l) => ({ ...l, ouvert: false })),
    offre(l) {
        return l.offres.find((o) => o.id === l.choisi) || l.offres[0];
    },
    montant(l) {
        return Math.round(this.offre(l).prix * l.quantite);
    },
    get retenues() {
        return this.lignes.filter((l) => l.retenue);
    },
    get retirees() {
        return this.lignes.filter((l) => !l.retenue);
    },
    get total() {
        return this.retenues.reduce((somme, l) => somme + this.montant(l), 0);
    },
    get reste() {
        return this.budget - this.total;
    },
    get marchands() {
        return new Set(this.retenues.map((l) => this.offre(l).marchand_id)).size;
    },
    /* Une marchandise choisie pour deux ingrédients n'est commandée qu'une fois, quantités additionnées. */
    get articles() {
        const parId = new Map();
        for (const l of this.retenues) {
            parId.set(l.choisi, Math.round(((parId.get(l.choisi) || 0) + l.quantite) * 100) / 100);
        }
        return [...parId].map(([id, quantite]) => ({ id, quantite }));
    },
    get suggestions() {
        const liste = [];
        for (const l of this.lignes) {
            const o = this.offre(l);
            const prix = Math.round(o.prix * (l.retenue ? l.pas : l.minimum));
            if (prix > this.reste) continue;
            liste.push({
                l,
                type: l.retenue ? 'plus' : 'ajout',
                prix,
                rang: (l.retenue ? 1 : 0),
                texte: (l.retenue ? t(':quantite de :produit', { quantite: qteUnite(l.pas, o.unite), produit: l.libelle.toLowerCase() }) : l.libelle) + ', ' + fcfa(prix),
            });
        }
        return liste.sort((a, b) => a.rang - b.rang || b.prix - a.prix).slice(0, 4);
    },
    plus(l) {
        l.quantite = Math.round((l.quantite + l.pas) * 100) / 100;
    },
    moins(l) {
        if (l.quantite - l.pas > 0.001) l.quantite = Math.round((l.quantite - l.pas) * 100) / 100;
    },
    choisir(l, id) {
        const avant = this.offre(l);
        l.choisi = id;
        if (this.offre(l).unite !== avant.unite) l.quantite = l.minimum;
        l.ouvert = false;
    },
    retirer(l) {
        l.retenue = false;
        l.ouvert = false;
    },
    remettre(l) {
        l.retenue = true;
        if (!(l.quantite > 0)) l.quantite = l.minimum;
    },
    appliquer(s) {
        if (s.type === 'plus') this.plus(s.l);
        else this.remettre(s.l);
    },
    qteUnite,
    fcfa,
}));

/*
 * Panier chez plusieurs marchands : quantités, articles retirés et totaux en direct.
 * Les changements partent avec la commande ; le serveur recalcule tout aux prix du jour.
 */
Alpine.data('panier', (config) => ({
    articles: config.articles,
    libres: config.libres,
    quantites: Object.fromEntries(config.articles.map((a) => [a.id, a.quantite])),
    retirees: [],
    quantite(id) {
        return Math.max(0, Number(this.quantites[id]) || 0);
    },
    montant(id) {
        const article = this.articles.find((a) => a.id === id);
        return article ? Math.round(article.prix * this.quantite(id)) : 0;
    },
    sousTotal(marchand) {
        return this.articles.filter((a) => a.marchand === marchand).reduce((somme, a) => somme + this.montant(a.id), 0);
    },
    actif(marchand) {
        return (
            this.articles.some((a) => a.marchand === marchand && this.quantite(a.id) > 0) ||
            this.libres.some((cle) => cle.startsWith(marchand + ':') && !this.retirees.includes(cle))
        );
    },
    get total() {
        return this.articles.reduce((somme, a) => somme + this.montant(a.id), 0);
    },
    get marchands() {
        const ids = new Set([...this.articles.map((a) => a.marchand), ...this.libres.map((cle) => Number(cle.split(':')[0]))]);
        return [...ids].filter((id) => this.actif(id)).length;
    },
    get vide() {
        return this.articles.every((a) => this.quantite(a.id) <= 0) && this.libres.every((cle) => this.retirees.includes(cle));
    },
    plus(id) {
        this.quantites[id] = Math.round((this.quantite(id) + 1) * 100) / 100;
    },
    moins(id) {
        this.quantites[id] = Math.max(0, Math.round((this.quantite(id) - 1) * 100) / 100);
    },
    fcfa,
}));

/*
 * Fiche plat de la direction : lignes d'ingrédients à ajouter, retirer et ordonner,
 * avec le total des parts du budget (BUD-02).
 */
let numeroLigne = 0;
Alpine.data('fichePlat', (lignes, offres) => ({
    lignes: lignes.map((l, i) => ({ ...l, cle: ++numeroLigne, offre: offres[i] || null, motInitial: l.mot_cle })),
    get totalParts() {
        return this.lignes.reduce((somme, l) => somme + (Number(l.part) || 0), 0);
    },
    ajouter() {
        this.lignes.push({ libelle: '', mot_cle: '', essentiel: true, part: 5, quantite_min: 1, cle: ++numeroLigne, offre: null, motInitial: '' });
        this.$nextTick(() => document.getElementById('ing-libelle-' + (this.lignes.length - 1))?.focus());
    },
    retirer(index) {
        if (this.lignes.length > 1) this.lignes.splice(index, 1);
    },
    monter(index) {
        if (index > 0) this.lignes.splice(index - 1, 2, this.lignes[index], this.lignes[index - 1]);
    },
    descendre(index) {
        if (index < this.lignes.length - 1) this.lignes.splice(index, 2, this.lignes[index + 1], this.lignes[index]);
    },
    fcfa,
}));

/*
 * Suggestions pendant la frappe dans la barre de recherche (REC-08).
 * Flèches haut et bas pour choisir, Entrée pour ouvrir, Échap pour fermer.
 */
Alpine.data('suggestions', (url) => ({
    ouvert: false,
    liste: [],
    titre: null,
    actif: -1,
    controleur: null,
    async charger() {
        const saisie = this.$refs.champ.value;
        this.controleur?.abort();
        this.controleur = new AbortController();
        try {
            const reponse = await fetch(`${url}?q=${encodeURIComponent(saisie)}`, {
                headers: { Accept: 'application/json' },
                signal: this.controleur.signal,
            });
            if (!reponse.ok) return;
            const donnees = await reponse.json();
            this.liste = donnees.suggestions || [];
            this.titre = donnees.titre;
            this.actif = -1;
            this.ouvert = this.liste.length > 0 && document.activeElement === this.$refs.champ;
        } catch {
            // Requête remplacée par une frappe plus récente, ou connexion coupée.
        }
    },
    bas() {
        if (!this.ouvert) return this.charger();
        this.actif = (this.actif + 1) % this.liste.length;
    },
    haut() {
        if (!this.ouvert) return;
        this.actif = this.actif <= 0 ? this.liste.length - 1 : this.actif - 1;
    },
    valider(evenement) {
        if (this.ouvert && this.actif >= 0) {
            evenement.preventDefault();
            window.location.href = this.liste[this.actif].url;
        }
    },
    fermer() {
        this.ouvert = false;
        this.actif = -1;
    },
}));

/*
 * Formulaire en étapes (inscription d'un marchand) : chaque étape est vérifiée
 * avant de passer à la suivante ; le serveur vérifie tout à l'envoi.
 */
Alpine.data('etapes', (initiale = 1, total = 4) => ({
    etape: initiale,
    total,
    suivante() {
        if (!this.verifier()) return;
        this.etape = Math.min(this.total, this.etape + 1);
        this.$nextTick(() => this.$root.scrollIntoView({ block: 'start' }));
    },
    precedente() {
        this.etape = Math.max(1, this.etape - 1);
        this.$nextTick(() => this.$root.scrollIntoView({ block: 'start' }));
    },
    envoyer(evenement) {
        for (let n = 1; n <= this.total; n++) {
            if (!this.verifier(n)) {
                evenement.preventDefault();
                this.etape = n;
                return;
            }
        }
    },
    verifier(numero = this.etape) {
        const section = this.$root.querySelector(`[data-etape="${numero}"]`);
        if (!section) return true;
        for (const champ of section.querySelectorAll('input:not([type=hidden]), select, textarea')) {
            if (!champ.disabled && !champ.checkValidity()) {
                this.etape = numero;
                this.$nextTick(() => champ.reportValidity());
                return false;
            }
        }
        for (const groupe of section.querySelectorAll('[data-groupe-requis]')) {
            const message = groupe.querySelector('[data-message]');
            if (!groupe.querySelector('input:checked')) {
                message?.removeAttribute('hidden');
                this.etape = numero;
                this.$nextTick(() => groupe.scrollIntoView({ block: 'center' }));
                return false;
            }
            message?.setAttribute('hidden', '');
        }
        for (const cache of section.querySelectorAll('input[type=hidden][data-requis]')) {
            const message = document.querySelector(cache.dataset.requis);
            if (!cache.value) {
                message?.removeAttribute('hidden');
                this.etape = numero;
                this.$nextTick(() => message?.scrollIntoView({ block: 'center' }));
                return false;
            }
            message?.setAttribute('hidden', '');
        }
        return true;
    },
}));

/*
 * Hors connexion (lot 3). Le service worker public/sw.js garde les dernières pages publiques vues ;
 * une page servie depuis cette copie porte data-copie (date d'enregistrement) sur <html>.
 */
const CACHE_PAGES = 'kiyekou-pages-v1'; // même nom que dans public/sw.js

function dateLisible(iso) {
    const date = iso ? new Date(iso) : null;
    if (!date || Number.isNaN(date.getTime())) return '';
    const langue = document.documentElement.lang || 'fr';
    const locale = Intl.DateTimeFormat.supportedLocalesOf([langue]).length ? langue : 'fr';

    return new Intl.DateTimeFormat(locale, { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit', timeZone: 'Africa/Lome' }).format(date);
}

/* Titre gardé par le service worker : « Commande KYK-AB12 – Marché… – KIYèKOU » devient « Commande KYK-AB12 ». */
function titreLisible(code) {
    if (!code) return '';
    const texte = new DOMParser().parseFromString(decodeURIComponent(code), 'text/html').documentElement.textContent || '';

    return texte.split(/\s–\s/)[0].trim();
}

Alpine.data('reseau', () => ({
    horsLigne: !navigator.onLine,
    copie: document.documentElement.hasAttribute('data-copie'),
    refus: false,
    quand: '',
    get visible() {
        return this.horsLigne || this.copie || this.refus;
    },
    init() {
        this.quand = dateLisible(document.documentElement.dataset.copie);
        window.addEventListener('online', () => {
            this.horsLigne = false;
            this.refus = false;
        });
        window.addEventListener('offline', () => (this.horsLigne = true));
        window.addEventListener('envoi-impossible', () => {
            this.horsLigne = true;
            this.refus = true;
        });
    },
}));

Alpine.data('pagesEnregistrees', (libelleDate = 'Enregistrée le :date') => ({
    disponible: 'caches' in window,
    pret: false,
    tickets: [],
    pages: [],
    async init() {
        if (!this.disponible) return;
        try {
            const cache = await caches.open(CACHE_PAGES);
            const entrees = await Promise.all(
                (await cache.keys()).map(async (requete) => {
                    const reponse = await cache.match(requete);
                    const url = new URL(requete.url);
                    const date = reponse?.headers.get('X-Enregistree-Le') || '';

                    return {
                        url: url.pathname + url.search,
                        titre: titreLisible(reponse?.headers.get('X-Titre')) || url.pathname,
                        date,
                        quand: libelleDate.replace(':date', dateLisible(date)),
                    };
                }),
            );
            entrees.sort((a, b) => b.date.localeCompare(a.date));
            this.tickets = entrees.filter((page) => page.url.startsWith('/c/'));
            this.pages = entrees.filter((page) => !page.url.startsWith('/c/'));
        } catch {
            // Stockage refusé par le navigateur (navigation privée) : rien à montrer.
        } finally {
            this.pret = true;
        }
    },
    async effacer() {
        await caches.delete(CACHE_PAGES);
        this.tickets = [];
        this.pages = [];
    },
}));

Alpine.start();

if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // Sans service worker, le site marche normalement, sans copie hors connexion.
        });
    });
}

/* Sans réseau, un formulaire qui enregistre quelque chose n'est pas envoyé : le bandeau le dit. */
document.addEventListener(
    'submit',
    (evenement) => {
        const formulaire = evenement.target;
        if (navigator.onLine || !(formulaire instanceof HTMLFormElement) || formulaire.method !== 'post') return;
        evenement.preventDefault();
        evenement.stopImmediatePropagation();
        window.dispatchEvent(new CustomEvent('envoi-impossible'));
    },
    true,
);

/* Photos réduites dans le téléphone avant l'envoi (VIT-07) : moins de données à envoyer. */
document.addEventListener('change', async (evenement) => {
    const champ = evenement.target;
    if (!(champ instanceof HTMLInputElement) || champ.type !== 'file' || !champ.hasAttribute('data-compresser')) return;
    const fichier = champ.files?.[0];
    if (!fichier || !fichier.type.startsWith('image/')) return;

    if (fichier.size > 250 * 1024 && 'createImageBitmap' in window) {
        try {
            const image = await createImageBitmap(fichier, { imageOrientation: 'from-image' });
            const ratio = Math.min(1, 1280 / Math.max(image.width, image.height));
            const toile = document.createElement('canvas');
            toile.width = Math.round(image.width * ratio);
            toile.height = Math.round(image.height * ratio);
            toile.getContext('2d').drawImage(image, 0, 0, toile.width, toile.height);
            const blob = await new Promise((ok) => toile.toBlob(ok, 'image/jpeg', 0.78));
            if (blob && blob.size < fichier.size) {
                const transfert = new DataTransfer();
                transfert.items.add(new File([blob], fichier.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }));
                champ.files = transfert.files;
            }
        } catch {
            // On garde la photo d'origine : le serveur la réduira.
        }
    }

    const apercu = champ.dataset.apercu ? document.querySelector(champ.dataset.apercu) : null;
    if (apercu && champ.files?.[0]) {
        apercu.src = URL.createObjectURL(champ.files[0]);
        apercu.hidden = false;
    }
});

/* Confirmation avant une action qu'on ne peut pas défaire. */
document.addEventListener('submit', (evenement) => {
    const formulaire = evenement.target;
    if (formulaire instanceof HTMLFormElement && formulaire.dataset.confirmer && !window.confirm(formulaire.dataset.confirmer)) {
        evenement.preventDefault();
    }
});

/* Le bouton « Trier par proximité » de la recherche demande la position du téléphone. */
document.addEventListener('click', (evenement) => {
    const bouton = evenement.target.closest('[data-proximite]');
    if (!bouton) return;
    const formulaire = bouton.closest('form');
    const etat = document.querySelector(bouton.dataset.proximite);
    if (!navigator.geolocation || !window.isSecureContext) {
        if (etat) etat.textContent = t("La position n'est disponible qu'en HTTPS ou sur un téléphone récent.");
        return;
    }
    if (etat) etat.textContent = t('Recherche de votre position…');
    navigator.geolocation.getCurrentPosition(
        (position) => {
            formulaire.querySelector('[name=lat]').value = position.coords.latitude.toFixed(6);
            formulaire.querySelector('[name=lng]').value = position.coords.longitude.toFixed(6);
            const tri = formulaire.querySelector('[data-tri-proximite]') ?? formulaire.querySelector('input[name=tri]');
            tri.disabled = false;
            tri.value = 'proximite';
            formulaire.submit();
        },
        () => {
            if (etat) etat.textContent = t('Position refusée ou introuvable : les résultats restent triés par prix.');
        },
        { enableHighAccuracy: false, timeout: 15000, maximumAge: 300000 },
    );
});

/* Copier le code de commande. */
document.addEventListener('click', async (evenement) => {
    const bouton = evenement.target.closest('[data-copier]');
    if (!bouton) return;
    try {
        await navigator.clipboard.writeText(bouton.dataset.copier);
        const texte = bouton.textContent;
        bouton.textContent = t('Code copié');
        setTimeout(() => (bouton.textContent = texte), 1800);
    } catch {
        window.prompt(t('Copiez le code :'), bouton.dataset.copier);
    }
});

/* Enregistrer le QR code en image PNG, avec le code écrit dessous. */
document.addEventListener('click', async (evenement) => {
    const bouton = evenement.target.closest('[data-telecharger-qr]');
    if (!bouton) return;
    const svg = document.querySelector(bouton.dataset.telechargerQr)?.querySelector('svg');
    if (!svg) return;
    const image = new Image();
    image.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(new XMLSerializer().serializeToString(svg));
    await image.decode();
    const cote = 720;
    const toile = document.createElement('canvas');
    toile.width = cote;
    toile.height = cote + 110;
    const ctx = toile.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, toile.width, toile.height);
    ctx.drawImage(image, 50, 50, cote - 100, cote - 100);
    ctx.fillStyle = '#171e48';
    ctx.font = 'bold 52px system-ui, sans-serif';
    ctx.textAlign = 'center';
    ctx.fillText(bouton.dataset.code || '', cote / 2, cote + 40);
    const lien = document.createElement('a');
    lien.download = (bouton.dataset.code || 'commande') + '.png';
    lien.href = toile.toDataURL('image/png');
    lien.click();
});

/* Page de suivi : se recharge quand le marchand change l'état de la commande. */
const suivi = document.querySelector('[data-suivi-statut]');
if (suivi) {
    // 30 secondes pour un ticket ; quelques secondes pour un paiement en attente de validation.
    const intervalle = Number(suivi.dataset.intervalle || 30000);
    setInterval(async () => {
        try {
            const reponse = await fetch(suivi.dataset.suiviStatut, { headers: { Accept: 'application/json' } });
            const donnees = await reponse.json();
            if (donnees.statut !== suivi.dataset.statut) window.location.reload();
        } catch {
            // Connexion coupée : on réessaiera au prochain passage.
        }
    }, intervalle);
}

/*
 * Espace marchand : vérifie les notifications toutes les 20 secondes,
 * sonne et vibre à l'arrivée d'une commande (MAR-05).
 */
const zoneNotifications = document.querySelector('[data-notifications]');
if (zoneNotifications) {
    let precedent = Number(zoneNotifications.dataset.nonLues || 0);
    let audio = null;
    const debloquer = () => {
        const Contexte = window.AudioContext || window.webkitAudioContext;
        if (!audio && Contexte) audio = new Contexte();
        audio?.resume?.();
    };
    ['click', 'touchstart', 'keydown'].forEach((type) => document.addEventListener(type, debloquer, { passive: true }));

    const bip = () => {
        if (!audio || audio.state !== 'running') return;
        const oscillateur = audio.createOscillator();
        const volume = audio.createGain();
        oscillateur.frequency.value = 880;
        volume.gain.setValueAtTime(0.0001, audio.currentTime);
        volume.gain.exponentialRampToValueAtTime(0.3, audio.currentTime + 0.02);
        volume.gain.exponentialRampToValueAtTime(0.0001, audio.currentTime + 0.45);
        oscillateur.connect(volume).connect(audio.destination);
        oscillateur.start();
        oscillateur.stop(audio.currentTime + 0.5);
    };

    const alerte = document.querySelector('[data-alerte-direct]');
    const verifier = async () => {
        try {
            const reponse = await fetch(zoneNotifications.dataset.notifications, { headers: { Accept: 'application/json' } });
            if (!reponse.ok) return;
            const donnees = await reponse.json();
            document.querySelectorAll('[data-compteur-notifications]').forEach((el) => {
                el.textContent = donnees.non_lues;
                el.hidden = donnees.non_lues === 0;
            });
            if (donnees.non_lues > precedent && donnees.derniere) {
                bip();
                setTimeout(bip, 550);
                navigator.vibrate?.([200, 100, 200]);
                if (alerte) {
                    alerte.querySelector('[data-texte]').textContent = donnees.derniere.message;
                    if (donnees.derniere.lien) alerte.querySelector('a').href = donnees.derniere.lien;
                    alerte.hidden = false;
                }
            }
            precedent = donnees.non_lues;
        } catch {
            // Hors connexion : nouvelle tentative au prochain passage.
        }
    };
    setInterval(verifier, 20000);
}
