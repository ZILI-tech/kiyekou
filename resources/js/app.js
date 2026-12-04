import Alpine from 'alpinejs';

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

Alpine.start();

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
        if (etat) etat.textContent = "La position n'est disponible qu'en HTTPS ou sur un téléphone récent.";
        return;
    }
    if (etat) etat.textContent = 'Recherche de votre position…';
    navigator.geolocation.getCurrentPosition(
        (position) => {
            formulaire.querySelector('[name=lat]').value = position.coords.latitude.toFixed(6);
            formulaire.querySelector('[name=lng]').value = position.coords.longitude.toFixed(6);
            formulaire.querySelector('[name=tri]').value = 'proximite';
            formulaire.submit();
        },
        () => {
            if (etat) etat.textContent = "Position refusée ou introuvable : les résultats restent triés par prix.";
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
        bouton.textContent = 'Code copié';
        setTimeout(() => (bouton.textContent = texte), 1800);
    } catch {
        window.prompt('Copiez le code :', bouton.dataset.copier);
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
    setInterval(async () => {
        try {
            const reponse = await fetch(suivi.dataset.suiviStatut, { headers: { Accept: 'application/json' } });
            const donnees = await reponse.json();
            if (donnees.statut !== suivi.dataset.statut) window.location.reload();
        } catch {
            // Connexion coupée : on réessaiera au prochain passage.
        }
    }, 30000);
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
