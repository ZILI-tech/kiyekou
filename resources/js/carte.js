import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { t } from './textes';

/*
 * Cartes Leaflet + fonds OpenStreetMap (gratuits, sans clé).
 *  - data-carte="point"  : emplacement d'un marchand (vitrine, commande)
 *  - data-carte="plan"   : plan du marché, marqueurs chargés depuis data-source
 *  - data-carte="saisie" : épingle déplaçable + GPS du téléphone (inscription)
 */
const TUILES = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';

const echapper = (texte) =>
    String(texte ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

function fond(element, lat, lng, zoom) {
    const carte = L.map(element, { scrollWheelZoom: false }).setView([lat, lng], zoom);
    L.tileLayer(TUILES, { maxZoom: 19, attribution: ATTRIBUTION }).addTo(carte);
    return carte;
}

function pastille(pictogramme, couleur = '#2a3a86') {
    return L.divIcon({
        className: 'kk-pastille',
        html: `<span style="--c:${couleur}">${echapper(pictogramme || '')}</span>`,
        iconSize: [34, 34],
        iconAnchor: [17, 17],
        popupAnchor: [0, -16],
    });
}

function message(element, texte, ton) {
    if (!element) return;
    element.textContent = texte;
    element.dataset.ton = ton;
}

document.querySelectorAll('[data-carte="point"]').forEach((element) => {
    const lat = Number(element.dataset.lat);
    const lng = Number(element.dataset.lng);
    const carte = fond(element, lat, lng, Number(element.dataset.zoom || 18));
    L.marker([lat, lng], { icon: pastille(element.dataset.pictogramme, '#c2291c') }).addTo(carte);
});

const COULEURS_STATUT = { en_attente: '#b88700', actif: '#2a3a86', refuse: '#c2291c', suspendu: '#c2291c' };

document.querySelectorAll('[data-carte="plan"]').forEach((element) => {
    const carte = fond(element, Number(element.dataset.lat), Number(element.dataset.lng), Number(element.dataset.zoom || 17));
    carte.scrollWheelZoom.enable();
    const couche = L.layerGroup().addTo(carte);
    const filtres = element.dataset.filtres ? document.querySelector(element.dataset.filtres) : null;
    const compteur = element.dataset.compteur ? document.querySelector(element.dataset.compteur) : null;

    const charger = async () => {
        const parametres = filtres ? '?' + new URLSearchParams(new FormData(filtres)).toString() : '';
        const reponse = await fetch(element.dataset.source + parametres, { headers: { Accept: 'application/json' } });
        const points = await reponse.json();
        couche.clearLayers();
        const bornes = [];
        points.forEach((p) => {
            const details = [echapper(p.installation), echapper(p.emplacement)].filter(Boolean).join(', ');
            L.marker([p.lat, p.lng], { icon: pastille(p.pictogramme, COULEURS_STATUT[p.statut] || '#2a3a86') })
                .bindPopup(
                    `<strong>${echapper(p.nom)}</strong><br>${details}` +
                        (p.statut_libelle ? `<br>${echapper(p.statut_libelle)}` : '') +
                        `<br><a href="${p.url}">${echapper(t('Voir la fiche'))}</a>`,
                )
                .addTo(couche);
            bornes.push([p.lat, p.lng]);
        });
        if (bornes.length > 1) carte.fitBounds(bornes, { padding: [32, 32], maxZoom: 18 });
        if (compteur) compteur.textContent = points.length;
    };

    filtres?.addEventListener('change', charger);
    charger();
});

document.querySelectorAll('[data-carte="saisie"]').forEach((element) => {
    const champLat = document.querySelector(element.dataset.champLat);
    const champLng = document.querySelector(element.dataset.champLng);
    const champPrecision = element.dataset.champPrecision ? document.querySelector(element.dataset.champPrecision) : null;
    const etat = element.dataset.etat ? document.querySelector(element.dataset.etat) : null;
    const dejaPlace = champLat.value !== '' && champLng.value !== '';
    const depart = dejaPlace
        ? [Number(champLat.value), Number(champLng.value)]
        : [Number(element.dataset.centreLat), Number(element.dataset.centreLng)];

    const carte = fond(element, depart[0], depart[1], dejaPlace ? 19 : Number(element.dataset.zoom || 17));
    const epingle = L.marker(depart, { draggable: true, icon: pastille('📍', '#c2291c') });
    if (dejaPlace) epingle.addTo(carte);

    const placer = (lat, lng, precision = null) => {
        champLat.value = lat.toFixed(7);
        champLng.value = lng.toFixed(7);
        if (champPrecision) champPrecision.value = precision === null ? '' : Math.round(precision);
        epingle.setLatLng([lat, lng]);
        if (!carte.hasLayer(epingle)) epingle.addTo(carte);
        const avertissement = champLat.dataset.requis ? document.querySelector(champLat.dataset.requis) : null;
        avertissement?.setAttribute('hidden', '');
    };

    epingle.on('dragend', () => {
        const p = epingle.getLatLng();
        placer(p.lat, p.lng);
        message(etat, t('Épingle déplacée à la main.'), 'ok');
    });
    carte.on('click', (e) => {
        placer(e.latlng.lat, e.latlng.lng);
        message(etat, t('Emplacement placé sur le plan.'), 'ok');
    });

    const bouton = element.dataset.bouton ? document.querySelector(element.dataset.bouton) : null;
    bouton?.addEventListener('click', () => {
        if (!navigator.geolocation || !window.isSecureContext) {
            message(etat, t("Le GPS du téléphone n'est disponible qu'en HTTPS. Touchez le plan pour placer l'épingle."), 'erreur');
            return;
        }
        message(etat, t('Recherche de la position…'), 'attente');
        navigator.geolocation.getCurrentPosition(
            (position) => {
                const { latitude, longitude, accuracy } = position.coords;
                placer(latitude, longitude, accuracy);
                carte.setView([latitude, longitude], 19);
                const precision = Math.round(accuracy);
                if (accuracy > 30) {
                    message(etat, t("Position trouvée à :precision m près : réessayez à découvert, ou déplacez l'épingle.", { precision }), 'attention');
                } else {
                    message(etat, t('Position trouvée à :precision m près.', { precision }), 'ok');
                }
            },
            (erreur) =>
                message(
                    etat,
                    erreur.code === 1
                        ? t("Autorisez l'accès à la position, ou touchez le plan pour placer l'épingle.")
                        : t("Position introuvable : touchez le plan pour placer l'épingle."),
                    'erreur',
                ),
            { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 },
        );
    });

    // Une carte affichée dans une étape d'abord masquée doit recalculer sa taille.
    new ResizeObserver(() => carte.invalidateSize()).observe(element);
});
