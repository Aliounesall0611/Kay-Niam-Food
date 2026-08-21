from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.enum.section import WD_SECTION
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.enum.style import WD_STYLE_TYPE
from docx.enum.text import WD_BREAK
from pathlib import Path

OUT = Path('docs/Cahier-des-charges-Kaay-Niam-Food.docx')
OUT.parent.mkdir(parents=True, exist_ok=True)

GREEN = '063D2E'; DARK = '02291F'; ORANGE = 'F5A20B'; CREAM = 'FFFDF6'
LIGHT_GREEN = 'E8F1ED'; LIGHT_ORANGE = 'FFF2D8'; GRAY = '5C6461'; LIGHT_GRAY = 'F3F5F4'

doc = Document()
sec = doc.sections[0]
sec.page_width, sec.page_height = Inches(8.5), Inches(11)
sec.top_margin = sec.bottom_margin = Inches(0.8)
sec.left_margin = sec.right_margin = Inches(0.85)
sec.header_distance = sec.footer_distance = Inches(0.42)

styles = doc.styles
normal = styles['Normal']
normal.font.name = 'Aptos'; normal.font.size = Pt(10.5); normal.font.color.rgb = RGBColor.from_string('202724')
normal.paragraph_format.space_after = Pt(6); normal.paragraph_format.line_spacing = 1.15
for nm, size, color, before, after in [('Heading 1',17,GREEN,16,8),('Heading 2',13,ORANGE,12,6),('Heading 3',11.5,DARK,8,4)]:
    s=styles[nm]; s.font.name='Aptos Display'; s.font.size=Pt(size); s.font.bold=True; s.font.color.rgb=RGBColor.from_string(color)
    s.paragraph_format.space_before=Pt(before); s.paragraph_format.space_after=Pt(after); s.paragraph_format.keep_with_next=True

def shade(cell, fill):
    tcPr=cell._tc.get_or_add_tcPr(); shd=tcPr.find(qn('w:shd'))
    if shd is None: shd=OxmlElement('w:shd'); tcPr.append(shd)
    shd.set(qn('w:fill'), fill)

def set_cell_margins(cell, top=90, start=120, bottom=90, end=120):
    tc=cell._tc; tcPr=tc.get_or_add_tcPr(); tcMar=tcPr.first_child_found_in('w:tcMar')
    if tcMar is None: tcMar=OxmlElement('w:tcMar'); tcPr.append(tcMar)
    for m,v in [('top',top),('start',start),('bottom',bottom),('end',end)]:
        node=tcMar.find(qn('w:'+m))
        if node is None: node=OxmlElement('w:'+m); tcMar.append(node)
        node.set(qn('w:w'),str(v)); node.set(qn('w:type'),'dxa')

def set_repeat_header(row):
    trPr=row._tr.get_or_add_trPr(); e=OxmlElement('w:tblHeader'); e.set(qn('w:val'),'true'); trPr.append(e)

def table(headers, rows, widths=None):
    t=doc.add_table(rows=1, cols=len(headers)); t.alignment=WD_TABLE_ALIGNMENT.CENTER; t.autofit=False
    hdr=t.rows[0]; set_repeat_header(hdr)
    for i,h in enumerate(headers):
        c=hdr.cells[i]; c.text=h; shade(c,GREEN); c.vertical_alignment=WD_CELL_VERTICAL_ALIGNMENT.CENTER; set_cell_margins(c)
        for r in c.paragraphs[0].runs: r.font.bold=True; r.font.color.rgb=RGBColor(255,255,255); r.font.size=Pt(9)
    for ri,row in enumerate(rows):
        cells=t.add_row().cells
        for i,val in enumerate(row):
            cells[i].text=str(val); set_cell_margins(cells[i]); cells[i].vertical_alignment=WD_CELL_VERTICAL_ALIGNMENT.CENTER
            if ri%2: shade(cells[i],LIGHT_GRAY)
            for p in cells[i].paragraphs:
                p.paragraph_format.space_after=Pt(2); p.paragraph_format.line_spacing=1.05
                for r in p.runs: r.font.size=Pt(8.6)
    if widths:
        for row in t.rows:
            for i,w in enumerate(widths): row.cells[i].width=Inches(w)
    doc.add_paragraph().paragraph_format.space_after=Pt(2)
    return t

def bullet(text, level=0):
    p=doc.add_paragraph(style='List Bullet' if level==0 else 'List Bullet 2'); p.paragraph_format.space_after=Pt(3); p.add_run(text); return p

def numbered(text):
    p=doc.add_paragraph(style='List Number'); p.paragraph_format.space_after=Pt(3); p.add_run(text); return p

def callout(title, text, fill=LIGHT_ORANGE):
    t=doc.add_table(rows=1, cols=1); t.autofit=False; t.columns[0].width=Inches(6.75)
    c=t.cell(0,0); shade(c,fill); set_cell_margins(c,150,180,150,180)
    p=c.paragraphs[0]; p.paragraph_format.space_after=Pt(3); r=p.add_run(title); r.bold=True; r.font.color.rgb=RGBColor.from_string(GREEN)
    p=c.add_paragraph(text); p.paragraph_format.space_after=Pt(0)
    doc.add_paragraph().paragraph_format.space_after=Pt(2)

def page_break(): doc.add_page_break()

# Header/footer
hp=sec.header.paragraphs[0]; hp.text='KAAY NIAM FOOD  |  CAHIER DES CHARGES'; hp.alignment=WD_ALIGN_PARAGRAPH.RIGHT
for r in hp.runs: r.font.name='Aptos'; r.font.size=Pt(8); r.font.bold=True; r.font.color.rgb=RGBColor.from_string(GREEN)
fp=sec.footer.paragraphs[0]; fp.alignment=WD_ALIGN_PARAGRAPH.CENTER
field=OxmlElement('w:fldSimple'); field.set(qn('w:instr'),'PAGE'); fp._p.append(field)

# Cover
for _ in range(5): doc.add_paragraph()
p=doc.add_paragraph(); p.alignment=WD_ALIGN_PARAGRAPH.CENTER
r=p.add_run('KAAY NIAM FOOD'); r.font.name='Aptos Display'; r.font.size=Pt(19); r.font.bold=True; r.font.color.rgb=RGBColor.from_string(ORANGE)
p=doc.add_paragraph(); p.alignment=WD_ALIGN_PARAGRAPH.CENTER
r=p.add_run('CAHIER DES CHARGES'); r.font.name='Aptos Display'; r.font.size=Pt(32); r.font.bold=True; r.font.color.rgb=RGBColor.from_string(GREEN)
p=doc.add_paragraph(); p.alignment=WD_ALIGN_PARAGRAPH.CENTER
r=p.add_run('Application de gestion, de commande client et de visibilité digitale'); r.font.size=Pt(14); r.font.color.rgb=RGBColor.from_string(GRAY)
doc.add_paragraph()
callout('Vision du projet', "Centraliser les opérations du fast-food, fluidifier la prise et le traitement des commandes, mieux piloter les ventes et offrir aux clients une expérience numérique simple, fiable et attractive.", LIGHT_GREEN)
p=doc.add_paragraph(); p.alignment=WD_ALIGN_PARAGRAPH.CENTER
r=p.add_run('Établissement : À côté de la salle Diouf Khéweul Fitness, à Bambey'); r.font.size=Pt(10); r.font.bold=True; r.font.color.rgb=RGBColor.from_string(DARK)
p=doc.add_paragraph(); p.alignment=WD_ALIGN_PARAGRAPH.CENTER
p.add_run('Slogan : Bon goût • Bonheur • Partage').italic=True
p=doc.add_paragraph(); p.alignment=WD_ALIGN_PARAGRAPH.CENTER
p.add_run('Version 1.0 — 19 août 2026').font.color.rgb=RGBColor.from_string(GRAY)
page_break()

doc.add_heading('1. Présentation générale', level=1)
doc.add_heading('1.1 Contexte', level=2)
doc.add_paragraph("Kaay Niam Food souhaite disposer d'une plateforme numérique unique pour gérer ses flux internes et développer sa visibilité. La solution doit relier l'activité commerciale, la caisse, la cuisine, les stocks, les clients et la communication, sans complexifier le travail quotidien des équipes.")
doc.add_heading('1.2 Objectifs', level=2)
for x in ["Réduire les erreurs et le temps de traitement des commandes.","Permettre aux clients de créer un compte, consulter le menu et commander.","Suivre en temps réel les ventes, paiements, dépenses, stocks et performances.","Améliorer la fidélisation grâce à l'historique, aux offres et aux notifications.","Renforcer la présence de la marque sur le web et les moteurs de recherche.","Fournir une base technique extensible à la livraison et au multisite."]: bullet(x)
doc.add_heading('1.3 Périmètre initial et hypothèses', level=2)
table(['Élément','Hypothèse de cadrage'],[
('Établissement','Un point de vente à Bambey, architecture extensible à plusieurs succursales.'),
('Support','Application web responsive et installable (PWA) sur téléphone, tablette et ordinateur.'),
('Langue','Français au lancement ; contenus wolof possibles dans une évolution.'),
('Paiements','Espèces et paiement à la remise au MVP ; mobile money et paiement en ligne après validation du prestataire.'),
('Livraison','Retrait sur place au MVP ; livraison activable avec zones, frais et affectation d’un livreur.'),
('Téléphones','Tous les numéros légaux pourront être configurés, avec un libellé par usage.'),
], [1.45,5.3])
callout('Décisions à confirmer', "Mode de livraison, prestataire de paiement, politique de fidélité, règles d'annulation, horaires, zones desservies, taxes applicables et responsables autorisés à modifier les prix.")

doc.add_heading('2. Parties prenantes et profils', level=1)
table(['Profil','Responsabilités et droits principaux'],[
('Client','Créer un compte, consulter le menu, personnaliser le panier, commander, payer selon les options disponibles, suivre la commande et consulter son historique.'),
('Caissier','Créer une commande comptoir, encaisser, imprimer ou partager un reçu, gérer les remises autorisées et clôturer sa caisse.'),
('Cuisine','Visualiser la file de préparation, accepter une commande, mettre à jour les étapes et signaler un article indisponible.'),
('Livreur','Voir les livraisons affectées, contacter le client, changer le statut et confirmer la remise.'),
('Gérant','Gérer menu, prix, promotions, stocks, dépenses, personnel, rapports, clients et paramètres du point de vente.'),
('Administrateur','Gérer les rôles, droits, configurations sensibles, sauvegardes, intégrations et journaux d’audit.'),
], [1.25,5.5])

doc.add_heading('3. Parcours client cible', level=1)
for x in [
"Le visiteur accède au site, découvre la marque, les horaires, l'adresse et les produits disponibles.",
"Il crée un compte par téléphone ou courriel, ou se connecte à un compte existant.",
"Il choisit le mode retrait ou livraison, consulte les catégories puis ajoute des produits et options au panier.",
"Le système vérifie disponibilités, horaires, minimum de commande, zone et frais éventuels.",
"Le client confirme ses coordonnées et le moyen de paiement, puis valide la commande.",
"Il reçoit une confirmation et suit les statuts : reçue, confirmée, en préparation, prête, en livraison, livrée ou annulée.",
"Après livraison, il peut évaluer la commande, la recommander et consulter ses points ou avantages éventuels."
]: numbered(x)

page_break()
doc.add_heading('4. Exigences fonctionnelles — espace public et client', level=1)
table(['ID','Exigence','Priorité','Critère de validation'],[
('CL-01','Accueil avec identité Kaay Niam Food, produits vedettes, horaires, adresse, contact et appel à commander.','MVP','Informations visibles sur mobile et ordinateur.'),
('CL-02','Catalogue par catégories avec photo, nom, description, prix, disponibilité et allergènes configurables.','MVP','Un article indisponible ne peut pas être ajouté.'),
('CL-03','Recherche et filtres simples : catégorie, disponibilité et gamme de prix.','MVP','Résultats actualisés sans erreur.'),
('CL-04','Création de compte par téléphone ou courriel avec consentement et validation.','MVP','Le compte est unique et sécurisé.'),
('CL-05','Connexion, déconnexion, mot de passe oublié et gestion du profil.','MVP','Un client récupère son accès sans intervention du gérant.'),
('CL-06','Panier avec quantités, variantes, suppléments, instructions et calcul automatique du total.','MVP','Tous les montants sont recalculés côté serveur.'),
('CL-07','Commande en retrait ; livraison activable selon zone et horaires.','MVP/Phase 2','Les règles configurées bloquent les commandes non éligibles.'),
('CL-08','Choix du paiement disponible et génération d’une référence unique.','MVP','Aucune commande n’est créée sans référence.'),
('CL-09','Suivi de commande avec chronologie des statuts.','MVP','Le statut client correspond au statut opérationnel.'),
('CL-10','Historique, détail et fonction “commander à nouveau”.','MVP','Un ancien panier peut être recréé avec les prix actuels.'),
('CL-11','Avis et note après commande livrée, soumis à modération.','Phase 2','Seul un achat livré peut être évalué.'),
('CL-12','Coupons, promotions et fidélité avec règles de validité.','Phase 2','Les avantages ne peuvent pas être cumulés hors règles.'),
], [0.6,3.15,0.75,2.25])

doc.add_heading('5. Exigences fonctionnelles — commandes et opérations', level=1)
table(['ID','Exigence','Priorité','Critère de validation'],[
('OP-01','Tableau des commandes en temps réel, filtré par canal et statut.','MVP','Toute nouvelle commande apparaît sans rechargement manuel.'),
('OP-02','Création de commandes comptoir par le caissier.','MVP','La commande utilise le même catalogue et le même stock.'),
('OP-03','Écran cuisine avec temps écoulé, priorité et détails de préparation.','MVP','Les tickets sont triés et changent de colonne selon le statut.'),
('OP-04','Annulation, remboursement et remise soumis aux droits et à un motif obligatoire.','MVP','Chaque action sensible est journalisée.'),
('OP-05','Reçu numérique/imprimable avec référence, articles, total et paiement.','MVP','Le reçu correspond exactement à la transaction.'),
('OP-06','Affectation au livreur et preuve de remise.','Phase 2','Une livraison possède un livreur et une heure de remise.'),
('OP-07','Notifications client lors des changements importants.','MVP','Une notification est enregistrée avec son résultat d’envoi.'),
('OP-08','Gestion des commandes programmées.','Phase 2','Le système réserve un créneau et avertit la cuisine au bon moment.'),
], [0.6,3.15,0.75,2.25])

doc.add_heading('6. Caisse et paiements', level=1)
for x in ["Ouverture et fermeture de caisse par session et par caissier.","Enregistrement des entrées, sorties, écarts et justificatifs.","Paiements multiples configurables : espèces, mobile money, carte ou paiement à la livraison.","Statuts de paiement séparés des statuts de commande.","Rapprochement quotidien entre commandes, encaissements, remboursements et caisse réelle.","Export comptable CSV/PDF et historique non modifiable des transactions."]: bullet(x)

doc.add_heading('7. Catalogue, recettes et stocks', level=1)
table(['Domaine','Fonctions attendues'],[
('Catalogue','Catégories, produits, variantes, suppléments, prix, photos, disponibilité, ordre d’affichage et plages horaires.'),
('Recettes','Fiches techniques reliant un produit aux ingrédients et quantités consommées.'),
('Stock','Entrées, sorties, pertes, ajustements, inventaires et stock théorique/réel.'),
('Alertes','Seuil minimum, rupture prochaine, expiration et anomalie de consommation.'),
('Achats','Fournisseurs, bons d’achat, coûts, réception et historique des prix.'),
('Traçabilité','Auteur, date, motif et ancienne/nouvelle valeur pour tout ajustement sensible.'),
], [1.3,5.45])

page_break()
doc.add_heading('8. Gestion financière et pilotage', level=1)
doc.add_paragraph("Le tableau de bord doit présenter des indicateurs compréhensibles, filtrables par période et exportables. Les montants devront être exprimés en F CFA, avec des règles d'arrondi cohérentes.")
table(['Indicateur','Définition minimale'],[
('Chiffre d’affaires','Somme des ventes confirmées, ventilée par canal et moyen de paiement.'),
('Panier moyen','Chiffre d’affaires divisé par le nombre de commandes payées.'),
('Marge estimée','Ventes diminuées du coût théorique des ingrédients et emballages.'),
('Produits les plus vendus','Classement par quantité et chiffre d’affaires.'),
('Annulations/remises','Nombre, montant, motif et utilisateur responsable.'),
('Temps de préparation','Moyenne et médiane entre confirmation et disponibilité.'),
('Stock et pertes','Valeur du stock, ruptures, écarts d’inventaire et pertes déclarées.'),
('Clients','Nouveaux clients, fréquence, réachat et clients inactifs.'),
], [1.7,5.05])

doc.add_heading('9. Visibilité, marketing et fidélisation', level=1)
for x in [
"Pages publiques optimisées pour le référencement local : Bambey, adresse, horaires, menu et coordonnées.",
"Partage social des produits et promotions avec image, titre et lien adaptés.",
"Gestion de bannières, produits vedettes, promotions et périodes de publication.",
"Collecte du consentement marketing et possibilité de désabonnement.",
"Segmentation simple : nouveaux clients, habitués, inactifs, gros paniers et anniversaires si renseignés.",
"Campagnes par notification, SMS, WhatsApp ou courriel selon les intégrations légalement disponibles.",
"Mesure des visites, ajouts au panier, conversions, codes promotionnels et sources d’acquisition.",
"Lien direct vers itinéraire, appel, WhatsApp et réseaux sociaux officiels."
]: bullet(x)

doc.add_heading('10. Administration et paramètres', level=1)
for x in ["Gestion des utilisateurs internes, rôles et permissions fines.","Horaires normaux, fermetures exceptionnelles, délais et capacité maximale de commandes.","Zones de livraison, frais, minimum de commande et délais estimés.","Numéros de téléphone configurables avec libellés : commandes, WhatsApp, livraison ou administration.","Adresse officielle : À côté de la salle Diouf Khéweul Fitness, à Bambey.","Identité visuelle : logo, palette, slogan et visuels administrables.","Journal d’audit consultable et exportable pour les opérations sensibles."]: bullet(x)

doc.add_heading('11. Règles de gestion essentielles', level=1)
table(['ID','Règle'],[
('RG-01','Une commande possède une référence unique et ne peut être supprimée ; elle peut seulement être annulée avec motif.'),
('RG-02','Le prix appliqué est enregistré dans la ligne de commande et ne change pas après validation.'),
('RG-03','Un produit indisponible, hors plage ou sans prix actif ne peut pas être commandé.'),
('RG-04','Le stock est décrémenté selon la recette au statut configuré, avec restauration contrôlée en cas d’annulation.'),
('RG-05','Une remise ou un remboursement exige un droit spécifique et laisse une trace d’audit.'),
('RG-06','Les statuts suivent un ordre autorisé ; les retours arrière sont limités et journalisés.'),
('RG-07','Les données personnelles et messages marketing sont traités selon le consentement du client.'),
('RG-08','Les rapports financiers reposent sur les paiements validés et distinguent ventes, annulations et remboursements.'),
], [0.7,6.05])

page_break()
doc.add_heading('12. Exigences non fonctionnelles', level=1)
table(['Domaine','Exigence cible'],[
('Ergonomie','Interface mobile-first ; actions principales réalisables en quelques gestes ; textes lisibles et contrastés.'),
('Performance','Affichage courant inférieur à 3 secondes sur connexion mobile correcte ; API paginée et optimisée.'),
('Disponibilité','Objectif de disponibilité mensuelle de 99,5 %, hors maintenance planifiée.'),
('Sécurité','HTTPS, mots de passe hachés, contrôle d’accès par rôle, protection CSRF/XSS/injection, limitation des tentatives.'),
('Confidentialité','Collecte minimale, consentement, durée de conservation, export et suppression selon politique validée.'),
('Sauvegardes','Sauvegarde quotidienne automatisée, chiffrée et test de restauration périodique.'),
('Traçabilité','Journal horodaté des connexions et actions critiques, protégé contre l’altération.'),
('Compatibilité','Versions récentes de Chrome, Edge, Firefox et Safari ; Android prioritaire ; mise en page responsive.'),
('Accessibilité','Navigation clavier, libellés explicites, contrastes suffisants et textes alternatifs des images.'),
('Évolutivité','Architecture permettant multisite, nouveaux paiements, nouveaux canaux et application mobile native.'),
], [1.25,5.5])

doc.add_heading('13. Architecture fonctionnelle proposée', level=1)
table(['Bloc','Contenu'],[
('Site public / PWA','Accueil, menu, compte client, panier, commande, suivi, historique et promotions.'),
('Back-office','Commandes, caisse, catalogue, stocks, achats, dépenses, clients, marketing, personnel et rapports.'),
('Écran cuisine','File de production simplifiée avec alertes temporelles et statuts.'),
('API métier','Authentification, commandes, paiements, catalogue, stocks, notifications et rapports.'),
('Base de données','Données clients, produits, commandes, transactions, stocks, paramètres et audits.'),
('Services externes','SMS/WhatsApp, courriel, paiement, cartographie et analytique, selon fournisseurs retenus.'),
], [1.35,5.4])

doc.add_heading('14. Données principales', level=1)
for x in ["Utilisateur, rôle, permission et session.","Client, adresse, consentement, fidélité et historique.","Catégorie, produit, variante, supplément, recette et allergène.","Commande, ligne de commande, statut, canal et chronologie.","Paiement, remboursement, caisse, dépense et justificatif.","Ingrédient, stock, mouvement, inventaire, fournisseur et achat.","Promotion, coupon, campagne, notification et avis.","Point de vente, horaire, zone de livraison et paramètre."]: bullet(x)

doc.add_heading('15. Identité visuelle et expérience', level=1)
table(['Élément','Prescription'],[
('Nom','Kaay Niam Food, orthographe strictement identique sur tous les écrans.'),
('Slogan','Bon goût • Bonheur • Partage.'),
('Couleurs','Vert forêt #063D2E, vert profond #02291F, orange doré #F5A20B, blanc chaud #FFFDF6.'),
('Usage','Orange pour appels à l’action et repères ; vert pour structure ; blanc chaud pour lisibilité.'),
('Photos','Produits réellement vendus, cadrage homogène, compression web optimisée et textes alternatifs.'),
('Responsive','Priorité aux écrans 360–430 px, puis tablette, caisse et ordinateur.'),
], [1.25,5.5])

page_break()
doc.add_heading('16. MVP recommandé', level=1)
callout('Principe', "Livrer d'abord un noyau fiable qui couvre la vente et l'exploitation quotidienne, puis ajouter livraison avancée, fidélité et automatisations marketing.", LIGHT_GREEN)
table(['Inclus dans le MVP','Reporté en phase suivante'],[
('Site public, menu et compte client','Programme de fidélité avancé'),
('Panier, retrait, commande et suivi','Livraison avec optimisation de tournées'),
('Commandes comptoir et caisse','Paiement en ligne si prestataire non validé'),
('Écran cuisine','Campagnes automatisées multicanales'),
('Catalogue, disponibilités et stocks essentiels','Prévisions de ventes et recommandations IA'),
('Dépenses, rapports de vente et audit','Application mobile native dédiée'),
('Administration, rôles et sauvegardes','Gestion multisite complète'),
], [3.35,3.4])

doc.add_heading('17. Planning indicatif', level=1)
table(['Phase','Durée indicative','Résultat attendu'],[
('Cadrage et UX','1 à 2 semaines','Règles validées, parcours, maquettes et backlog.'),
('Socle technique','1 semaine','Projet, sécurité, base de données et déploiement.'),
('Développement MVP','5 à 8 semaines','Fonctions client, caisse, cuisine, catalogue et rapports.'),
('Tests et recette','1 à 2 semaines','Corrections, validation métier et préparation des données.'),
('Formation et lancement','3 à 5 jours','Équipe formée, production ouverte et suivi renforcé.'),
('Évolutions','Par cycles','Livraison, paiement, fidélité et marketing avancé.'),
], [1.55,1.25,3.95])
doc.add_paragraph("Ces durées sont des ordres de grandeur. Le calendrier final dépendra de l'équipe, des intégrations, de la qualité des données et de la rapidité des validations.")

doc.add_heading('18. Livrables attendus', level=1)
for x in ["Cahier des charges validé et backlog priorisé.","Maquettes UX/UI mobile, tablette et ordinateur.","Code source documenté et versionné.","Base de données, migrations et jeu de données initial.","Application client, back-office et écran cuisine.","Documentation d’installation, d’exploitation et d’administration.","Plan de tests, rapport de recette et corrections bloquantes.","Formation du gérant et des utilisateurs clés.","Procédure de sauvegarde, restauration, maintenance et support."]: bullet(x)

doc.add_heading('19. Recette et critères d’acceptation', level=1)
for x in ["Tous les scénarios MVP sont exécutés avec succès sur mobile et ordinateur.","Les totaux, paiements, remises et rapports concordent sur un jeu de tests contrôlé.","Une commande web apparaît en caisse et en cuisine sans perte d’information.","Les droits empêchent chaque profil d’accéder aux fonctions non autorisées.","La sauvegarde et la restauration sont démontrées.","Aucun défaut critique de sécurité ou de confidentialité n’est ouvert.","Le gérant valide les textes, prix, photos, horaires, contacts et adresse avant lancement."]: bullet(x)

doc.add_heading('20. Risques et mesures préventives', level=1)
table(['Risque','Mesure'],[
('Connexion internet instable','PWA légère, reprise sur erreur, état clair et procédure de secours comptoir.'),
('Écart de stock','Recettes fiables, inventaires réguliers, motifs obligatoires et journal d’ajustement.'),
('Erreur de prix','Workflow de publication, droits limités et historique des modifications.'),
('Adoption difficile','Interfaces par rôle, formation courte, guides et période pilote.'),
('Fraude/remboursement abusif','Permissions, double validation selon seuil et audit complet.'),
('Dépendance à un prestataire','Interfaces d’intégration isolées et procédure de remplacement.'),
('Données clients exposées','Chiffrement, moindre privilège, sauvegardes protégées et mises à jour.'),
], [2.0,4.75])

doc.add_heading('21. Questions de validation avant développement', level=1)
for x in ["Quels numéros seront affichés et quel usage aura chacun ?","Le lancement inclut-il la livraison ou seulement le retrait ?","Quels moyens de paiement doivent fonctionner dès le premier jour ?","Qui peut annuler, rembourser, modifier un prix ou accorder une remise ?","Les recettes et stocks doivent-ils être gérés dès le MVP ?","Quel matériel est disponible : ordinateur, tablette, imprimante ticket, écran cuisine ?","Quelles sont les zones, frais, horaires et délais de livraison ?","Quel programme de fidélité souhaite le client ?","Quelles données existantes doivent être importées ?","Quel budget, quelle date cible et quel niveau de support après lancement ?"]: bullet(x)

doc.add_heading('22. Validation du cahier des charges', level=1)
doc.add_paragraph("La signature de cette section confirme l'accord sur le périmètre, les priorités et les hypothèses. Toute demande ultérieure modifiant les coûts, délais ou règles métier fera l'objet d'une évolution formalisée.")
table(['Partie','Nom et fonction','Date','Signature'],[
('Client — Kaay Niam Food','','',''),
('Prestataire / équipe projet','','',''),
], [1.7,2.4,1.0,1.65])

doc.core_properties.title = 'Cahier des charges — Kaay Niam Food'
doc.core_properties.subject = 'Application de gestion, commande client et visibilité digitale'
doc.core_properties.author = 'Kaay Niam Food'
doc.core_properties.keywords = 'fast-food, commande, caisse, stock, gestion, visibilité, Bambey'
doc.save(OUT)
print(OUT.resolve())
