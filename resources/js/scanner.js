import { t } from './textes';
import QrScanner from 'qr-scanner';

/*
 * Scan du QR code de commande avec la caméra du téléphone (CMD-10).
 * Le code lu est envoyé au formulaire de saisie, qui vérifie que la commande
 * appartient bien à ce marchand.
 */
const zone = document.querySelector('[data-scanner]');

if (zone) {
    const video = zone.querySelector('video');
    const etat = document.querySelector('[data-scanner-etat]');
    const formulaire = document.querySelector('[data-scanner-formulaire]');
    const extraire = (texte) => {
        const m = String(texte).toUpperCase().match(/KYK-?([A-Z0-9]{6})(?![A-Z0-9])/);
        return m ? 'KYK-' + m[1] : null;
    };
    const dire = (texte) => {
        if (etat) etat.textContent = texte;
    };

    const demarrer = async () => {
        if (!window.isSecureContext) {
            dire(t("La caméra ne fonctionne qu'en HTTPS. Saisissez le code de la commande ci-dessous."));
            return;
        }
        if (!(await QrScanner.hasCamera())) {
            dire(t('Aucune caméra trouvée : saisissez le code de la commande ci-dessous.'));
            return;
        }

        const scanner = new QrScanner(
            video,
            (resultat) => {
                const code = extraire(resultat.data);
                if (!code) {
                    dire(t("Ce QR code n'est pas un code de commande KIYèKOU."));
                    return;
                }
                scanner.stop();
                navigator.vibrate?.(120);
                dire(`Commande ${code} trouvée, ouverture…`);
                formulaire.querySelector('[name=code]').value = code;
                formulaire.submit();
            },
            { preferredCamera: 'environment', highlightScanRegion: true, highlightCodeOutline: true, returnDetailedScanResult: true },
        );

        try {
            await scanner.start();
            zone.hidden = false;
            dire(t('Placez le QR code du client dans le cadre.'));
        } catch {
            dire(t('Accès à la caméra refusé : autorisez-le dans le navigateur, ou saisissez le code ci-dessous.'));
        }
    };

    demarrer();
}
