/* Animations de l'interface. Aucune donnée n'est modifiée : seul l'affichage est animé. */
(() => {
    const mouvementReduit = matchMedia('(prefers-reduced-motion: reduce)').matches

    // Réglage lu par tous les graphiques ApexCharts de l'application.
    window.Apex = { chart: { animations: { enabled: !mouvementReduit } } }

    // Fond : un réseau de points reliés, qui se déplace lentement derrière la page.
    function reseau() {
        const toile = document.createElement('canvas')
        toile.className = 'la-reseau'
        toile.setAttribute('aria-hidden', 'true')
        document.body.prepend(toile)
        const c = toile.getContext('2d')
        const distance = 190
        let points = []
        let precedent = 0

        const adapter = () => {
            toile.width = innerWidth
            toile.height = innerHeight
            const nombre = Math.min(64, Math.round(innerWidth * innerHeight / 22000))
            points = Array.from({ length: nombre }, () => ({
                x: Math.random() * innerWidth, y: Math.random() * innerHeight,
                vx: (Math.random() - 0.5) * 0.5, vy: (Math.random() - 0.5) * 0.5, r: 1.2 + Math.random() * 2.6,
            }))
            dessiner()
        }

        const dessiner = () => {
            const couleur = document.documentElement.classList.contains('dark') ? '64, 224, 220' : '14, 130, 135'
            c.clearRect(0, 0, toile.width, toile.height)
            points.forEach((p, i) => {
                for (const q of points.slice(i + 1)) {
                    const d = Math.hypot(p.x - q.x, p.y - q.y)
                    if (d > distance) continue
                    c.strokeStyle = `rgba(${couleur}, ${0.55 * (1 - d / distance)})`
                    c.beginPath(); c.moveTo(p.x, p.y); c.lineTo(q.x, q.y); c.stroke()
                }
                c.fillStyle = `rgba(${couleur}, 0.75)`
                c.beginPath(); c.arc(p.x, p.y, p.r, 0, 7); c.fill()
            })
        }

        // 30 images par seconde suffisent ; le navigateur met la boucle en pause si l'onglet est caché.
        const avancer = (temps) => {
            requestAnimationFrame(avancer)
            if (temps - precedent < 32) return
            precedent = temps
            for (const p of points) {
                p.x += p.vx; p.y += p.vy
                if (p.x < 0 || p.x > toile.width) p.vx *= -1
                if (p.y < 0 || p.y > toile.height) p.vy *= -1
            }
            dessiner()
        }

        addEventListener('resize', adapter)
        adapter()
        if (!mouvementReduit) requestAnimationFrame(avancer)
    }
    document.addEventListener('DOMContentLoaded', reseau)

    if (mouvementReduit) return

    // Compte de 0 jusqu'à la valeur envoyée par le serveur, puis remet exactement le texte d'origine.
    function compter(element, retard) {
        const texte = element.textContent.trim()
        const trouve = texte.match(/^\d+(?:,(\d+))?/)
        if (!trouve) return

        const cible = parseFloat(trouve[0].replace(',', '.'))
        const decimales = trouve[1]?.length ?? 0
        const suite = texte.slice(trouve[0].length)
        const duree = 1900
        let debut = null
        let dernier = element.textContent

        const ecrire = (valeur) => { element.textContent = dernier = valeur }

        const etape = (temps) => {
            if (element.textContent !== dernier) return // un filtre a changé la valeur : on n'y touche plus
            debut ??= temps + retard
            const avance = Math.min(1, Math.max(0, (temps - debut) / duree))
            if (avance === 1) return ecrire(texte)
            const progression = 1 - Math.pow(1 - avance, 4)
            ecrire((cible * progression).toFixed(decimales).replace('.', ',') + suite)
            requestAnimationFrame(etape)
        }
        requestAnimationFrame(etape)
    }

    // Chaque nombre n'est compté qu'une fois : le comptage ne rejoue pas quand un filtre change.
    const dejaComptes = new WeakSet()
    const compterTout = (racine) => [...racine.querySelectorAll('[data-compter]')]
        .filter((e) => !dejaComptes.has(e))
        .forEach((e, i) => { dejaComptes.add(e); compter(e, 250 + i * 120) })

    document.addEventListener('DOMContentLoaded', () => compterTout(document))
    // Blocs que Livewire charge après la page, comme l'explication du score d'un étudiant.
    document.addEventListener('livewire:init', () => Livewire.hook('morphed', ({ el }) => compterTout(el)))
})()
