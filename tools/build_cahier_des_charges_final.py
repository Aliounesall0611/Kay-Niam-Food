from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from pathlib import Path

OUT = Path('docs/Cahier-des-charges-Kaay-Niam-Food-FINAL.docx')
OUT.parent.mkdir(parents=True, exist_ok=True)
GREEN, DARK, ORANGE, CREAM = '063D2E', '02291F', 'F5A20B', 'FFFDF6'
LIGHT_GREEN, LIGHT_ORANGE, LIGHT_GRAY, INK = 'E7F0EC', 'FFF2D8', 'F3F5F4', '202724'

doc = Document()
sec = doc.sections[0]
sec.page_width, sec.page_height = Inches(8.5), Inches(11)
sec.top_margin = sec.bottom_margin = Inches(0.82)
sec.left_margin = sec.right_margin = Inches(0.88)
sec.header_distance = sec.footer_distance = Inches(0.42)

normal = doc.styles['Normal']
normal.font.name = 'Aptos'; normal.font.size = Pt(10.5); normal.font.color.rgb = RGBColor.from_string(INK)
normal.paragraph_format.space_after = Pt(6); normal.paragraph_format.line_spacing = 1.15
for name,size,color,before,after in [('Heading 1',17,GREEN,16,8),('Heading 2',13,ORANGE,12,6),('Heading 3',11.5,DARK,8,4)]:
    s=doc.styles[name]; s.font.name='Aptos Display'; s.font.size=Pt(size); s.font.bold=True; s.font.color.rgb=RGBColor.from_string(color)
    s.paragraph_format.space_before=Pt(before); s.paragraph_format.space_after=Pt(after); s.paragraph_format.keep_with_next=True

def shade(cell, fill):
    tcPr=cell._tc.get_or_add_tcPr(); shd=tcPr.find(qn('w:shd'))
    if shd is None: shd=OxmlElement('w:shd'); tcPr.append(shd)
    shd.set(qn('w:fill'), fill)

def margins(cell, top=90, start=120, bottom=90, end=120):
    tcPr=cell._tc.get_or_add_tcPr(); tcMar=tcPr.first_child_found_in('w:tcMar')
    if tcMar is None: tcMar=OxmlElement('w:tcMar'); tcPr.append(tcMar)
    for n,v in [('top',top),('start',start),('bottom',bottom),('end',end)]:
        e=tcMar.find(qn('w:'+n))
        if e is None: e=OxmlElement('w:'+n); tcMar.append(e)
        e.set(qn('w:w'),str(v)); e.set(qn('w:type'),'dxa')

def repeat(row):
    trPr=row._tr.get_or_add_trPr(); e=OxmlElement('w:tblHeader'); e.set(qn('w:val'),'true'); trPr.append(e)

def add_table(headers, rows, widths):
    t=doc.add_table(rows=1, cols=len(headers)); t.alignment=WD_TABLE_ALIGNMENT.CENTER; t.autofit=False
    repeat(t.rows[0])
    for i,h in enumerate(headers):
        c=t.rows[0].cells[i]; c.text=h; shade(c,GREEN); margins(c); c.vertical_alignment=WD_CELL_VERTICAL_ALIGNMENT.CENTER
        for r in c.paragraphs[0].runs: r.bold=True; r.font.color.rgb=RGBColor(255,255,255); r.font.size=Pt(9)
    for ri,row in enumerate(rows):
        cells=t.add_row().cells
        for i,val in enumerate(row):
            cells[i].text=str(val); margins(cells[i]); cells[i].vertical_alignment=WD_CELL_VERTICAL_ALIGNMENT.CENTER
            if ri%2: shade(cells[i],LIGHT_GRAY)
            for p in cells[i].paragraphs:
                p.paragraph_format.space_after=Pt(2); p.paragraph_format.line_spacing=1.05
                for r in p.runs: r.font.size=Pt(8.7)
    for row in t.rows:
        for i,w in enumerate(widths): row.cells[i].width=Inches(w)
    doc.add_paragraph().paragraph_format.space_after=Pt(1)
    return t

def bullet(text, level=0):
    p=doc.add_paragraph(style='List Bullet' if level==0 else 'List Bullet 2'); p.paragraph_format.space_after=Pt(3); p.add_run(text)

def numbered(text):
    p=doc.add_paragraph(style='List Number'); p.paragraph_format.space_after=Pt(3); p.add_run(text)

def callout(title, text, fill=LIGHT_ORANGE):
    t=doc.add_table(rows=1, cols=1); t.autofit=False; c=t.cell(0,0); shade(c,fill); margins(c,150,180,150,180)
    p=c.paragraphs[0]; p.paragraph_format.space_after=Pt(3); r=p.add_run(title); r.bold=True; r.font.color.rgb=RGBColor.from_string(GREEN)
    p=c.add_paragraph(text); p.paragraph_format.space_after=Pt(0)
    doc.add_paragraph().paragraph_format.space_after=Pt(1)

def page(): doc.add_page_break()

# Running furniture
h=sec.header.paragraphs[0]; h.text='KAAY NIAM FOOD  |  CAHIER DES CHARGES'; h.alignment=WD_ALIGN_PARAGRAPH.RIGHT
for r in h.runs: r.font.name='Aptos'; r.font.size=Pt(8); r.bold=True; r.font.color.rgb=RGBColor.from_string(GREEN)
f=sec.footer.paragraphs[0]; f.alignment=WD_ALIGN_PARAGRAPH.CENTER
fld=OxmlElement('w:fldSimple'); fld.set(qn('w:instr'),'PAGE'); f._p.append(fld)

# Cover
for _ in range(5): doc.add_paragraph()
p=doc.add_paragraph(); p.alignment=WD_ALIGN_PARAGRAPH.CENTER
r=p.add_run('KAAY NIAM FOOD'); r.font.name='Aptos Display'; r.font.size=Pt(19); r.bold=True; r.font.color.rgb=RGBColor.from_string(ORANGE)
p=doc.add_paragraph(); p.alignment=WD_ALIGN_PARAGRAPH.CENTER
r=p.add_run('CAHIER DES CHARGES'); r.font.name='Aptos Display'; r.font.size=Pt(31); r.bold=True; r.font.color.rgb=RGBColor.from_string(GREEN)
p=doc.add_paragraph(); p.alignment=WD_ALIGN_PARAGRAPH.CENTER
r=p.add_run('Application web de visibilité, commande et gestion'); r.font.size=Pt(14); r.font.color.rgb=RGBColor.from_string('5C6461')
doc.add_paragraph()
callout('Vision', "Une application simple pour un petit fast-food : le client commande, le secrétaire ou caissier confirme chaque commande par téléphone, et l’administrateur pilote l’activité.", LIGHT_GREEN)
p=doc.add_paragraph(); p.alignment=WD_ALIGN_PARAGRAPH.CENTER
p.add_run('Laravel • Blade • Bootstrap CSS • PostgreSQL').bold=True
p=doc.add_paragraph(); p.alignment=WD_ALIGN_PARAGRAPH.CENTER
p.add_run('À côté de la salle Diouf Khéweul Fitness, à Bambey').font.color.rgb=RGBColor.from_string(DARK)
p=doc.add_paragraph(); p.alignment=WD_ALIGN_PARAGRAPH.CENTER
p.add_run('Bon goût • Bonheur • Partage').italic=True
p=doc.add_paragraph(); p.alignment=WD_ALIGN_PARAGRAPH.CENTER
p.add_run('Version finale de cadrage — 19 août 2026').font.color.rgb=RGBColor.from_string('5C6461')
page()

doc.add_heading('1. Présentation du projet',1)
doc.add_heading('1.1 Contexte',2)
doc.add_paragraph("Kaay Niam Food souhaite disposer d’une application web adaptée à son activité et à la taille de son établissement. La solution doit renforcer sa visibilité, permettre aux clients de commander et donner à l’équipe un moyen simple de recevoir, valider et suivre les commandes.")
doc.add_heading('1.2 Objectifs',2)
for x in ["Présenter le fast-food, ses menus, ses prix, ses horaires et ses coordonnées.","Permettre aux clients disposant d’un compte de constituer et confirmer un panier.","Réduire les fausses commandes grâce à une validation téléphonique obligatoire.","Notifier immédiatement le secrétaire ou caissier lors d’une nouvelle commande.","Suivre les commandes, paiements et principales statistiques.","Conserver une architecture simple, sécurisée et facile à maintenir."]: bullet(x)
doc.add_heading('1.3 Périmètre',2)
callout('Périmètre retenu', "Trois profils seulement : Client, Secrétaire/Caissier et Administrateur. Un seul point de vente à Bambey. L’architecture restera extensible sans introduire de complexité inutile dans le MVP.")

doc.add_heading('2. Profils utilisateurs',1)
add_table(['Profil','Droits et responsabilités'],[
('Client','Créer un compte, gérer son profil, consulter le menu, composer un panier, confirmer une commande, suivre son statut et consulter son historique.'),
('Secrétaire / Caissier','Recevoir les notifications, appeler le client, modifier la commande avec son accord, valider ou refuser, mettre à jour les statuts et enregistrer les paiements autorisés.'),
('Administrateur','Accès complet : commandes, utilisateurs, produits, catégories, prix, promotions, paiements, statistiques, paramètres, exports et journal d’activité.'),
],[1.45,5.2])
doc.add_heading('2.1 Restrictions principales',2)
for x in ["Le client ne peut modifier ni les prix ni les statuts.","Le secrétaire ne peut pas modifier les prix officiels ni les rôles.","Une commande n’est jamais supprimée physiquement : elle est annulée avec un motif.","Les actions sensibles sont réservées à l’administrateur et journalisées."]: bullet(x)

doc.add_heading('3. Parcours de commande et validation téléphonique',1)
for x in [
"Le client connecté consulte les produits et ajoute les articles, quantités, options et instructions à son panier.",
"Il renseigne ou confirme son numéro de téléphone, choisit le retrait ou la livraison si elle est activée, puis sélectionne un moyen de paiement.",
"Il confirme le panier. La commande reçoit une référence unique et le statut « En attente de validation » ; aucun paiement en ligne n’est encore demandé.",
"Le secrétaire ou caissier reçoit une notification visuelle et sonore contenant la référence, le client, l’heure et le montant estimé.",
"Le secrétaire appelle le client afin de confirmer son identité, les produits, les quantités, l’adresse éventuelle, le montant et le délai.",
"Après l’appel, il valide, modifie avec l’accord du client, indique « Client injoignable » ou refuse la commande avec un motif.",
"Si un paiement en ligne a été choisi, le lien de paiement sécurisé est généré seulement après validation.",
"La commande passe ensuite par la préparation, la disponibilité et la remise au client ou la livraison."
]: numbered(x)
doc.add_heading('3.1 Résultats possibles de l’appel',2)
add_table(['Décision','Conséquence'],[
('Validée','Date, heure et secrétaire sont enregistrés ; la commande peut être payée puis préparée.'),
('Modifiée','Les changements convenus sont enregistrés avec ancienne valeur, nouvelle valeur, auteur et date.'),
('Client injoignable','La commande reste bloquée ; une nouvelle tentative peut être planifiée avant annulation.'),
('Refusée','Un motif obligatoire est enregistré : produit indisponible, adresse non desservie, refus du client ou autre.'),
],[1.35,5.3])

page()
doc.add_heading('4. Cycle de vie d’une commande',1)
add_table(['Ordre','Statut','Signification'],[
('1','En attente de validation','Panier confirmé par le client, appel requis.'),
('2','Client injoignable','Tentative d’appel sans réponse.'),
('3','Validée','Commande confirmée par téléphone.'),
('4','En attente de paiement','Paiement numérique demandé.'),
('5','Payée','Paiement confirmé par le système ou encaissement enregistré.'),
('6','En préparation','La commande est en cours de réalisation.'),
('7','Prête','Commande prête à être retirée ou expédiée.'),
('8','Remise au client','Retrait terminé.'),
('9','Livrée','Livraison terminée, si le service est activé.'),
('10','Refusée / Annulée','Commande close avec motif.'),
],[0.65,1.65,4.35])
callout('Règle essentielle', "Le statut de paiement est géré séparément du statut opérationnel de la commande. Une commande peut être validée sans être encore payée.")

doc.add_heading('5. Fonctionnalités de l’espace client',1)
for x in ["Inscription, connexion, déconnexion et récupération du mot de passe.","Profil avec nom, téléphone et adresses.","Catalogue par catégories avec photos, descriptions, prix et disponibilité.","Panier avec quantités, options, suppléments et instructions.","Calcul automatique et vérifié du total.","Confirmation de commande et affichage de la référence.","Suivi simplifié des statuts.","Historique et possibilité de reconstituer une ancienne commande avec les prix actuels.","Annulation possible uniquement avant validation par le secrétaire."]: bullet(x)

doc.add_heading('6. Tableau de bord du secrétaire ou caissier',1)
for x in ["Notification d’une nouvelle commande avec signal sonore et compteur.","Files distinctes : à appeler, injoignables, validées, en préparation, prêtes et terminées.","Affichage de la référence, de l’heure, du client, du téléphone, du total, du paiement et du délai écoulé.","Bouton d’appel direct sur appareil compatible.","Validation, refus, motif et modification convenue.","Mise à jour des statuts autorisés.","Enregistrement d’un paiement en espèces.","Recherche par référence, client, téléphone, date ou statut.","Reçu imprimable ou partageable."]: bullet(x)

doc.add_heading('7. Administration et statistiques',1)
doc.add_heading('7.1 Gestion',2)
for x in ["Catégories, produits, variantes, photos, descriptions, prix et disponibilité.","Promotions simples, contenus de la page d’accueil, horaires et coordonnées.","Comptes clients et compte du secrétaire.","Moyens de paiement et paramètres métier.","Consultation de toutes les commandes, paiements, annulations et actions sensibles."]: bullet(x)
doc.add_heading('7.2 Indicateurs',2)
add_table(['Indicateur','Périmètre'],[
('Chiffre d’affaires','Jour, semaine, mois et période personnalisée.'),
('Commandes','Total, payées, validées, refusées et annulées.'),
('Panier moyen','Montant moyen des commandes payées.'),
('Produits','Plus vendus et moins vendus.'),
('Paiements','Répartition par moyen de paiement.'),
('Clients','Nouveaux clients, clients réguliers et fréquence de commande.'),
('Activité','Heures et jours les plus actifs.'),
],[1.55,5.1])

page()
doc.add_heading('8. Paiements et sécurité financière',1)
doc.add_heading('8.1 Moyens recommandés',2)
add_table(['Méthode','Usage recommandé','Contrôle'],[
('Espèces','Au retrait ou à la livraison. Moyen de lancement le plus simple.','Montant reçu, monnaie rendue, date et caissier enregistrés.'),
('Mobile Money via API','Après validation téléphonique. Solution recommandée pour Orange Money, Wave ou autre canal disponible.','Confirmation serveur du prestataire ; aucun code secret stocké.'),
('Carte bancaire','Option ultérieure selon la demande et le prestataire.','Page de paiement hébergée et conformité du prestataire.'),
('Transfert manuel','Solution provisoire seulement.','Vérification humaine obligatoire ; capture d’écran insuffisante.'),
],[1.3,2.85,2.55])
doc.add_heading('8.2 Flux sécurisé',2)
for x in ["La commande est confirmée par le client mais reste impayée.","Le secrétaire appelle et valide la commande.","L’application crée ensuite une demande de paiement chez le prestataire.","Le client effectue le paiement sur l’interface sécurisée du prestataire.","Le prestataire appelle un webhook Laravel signé.","Laravel vérifie la signature, la référence, le montant, la devise XOF et l’unicité de la transaction.","Le paiement est marqué comme payé une seule fois, dans une transaction PostgreSQL."]: numbered(x)
callout('Interdiction', "L’application ne demande ni ne conserve le code secret Mobile Money, le code OTP ou les données complètes d’une carte. Une capture d’écran ne valide jamais automatiquement un paiement.")

doc.add_heading('9. Produits, prix et disponibilité',1)
for x in ["Catégories configurables : Fatayas, Burgers, Sandwichs, Tacos, Menus, Boissons et Accompagnements.","Chaque produit possède nom, description, photo, prix, options, disponibilité et ordre d’affichage.","Seul l’administrateur peut changer le prix officiel.","Le prix appliqué est copié dans la ligne de commande et reste inchangé dans l’historique.","Un produit indisponible ne peut pas être ajouté à une nouvelle commande.","Le MVP gère la disponibilité sans imposer une gestion complète des stocks."]: bullet(x)

doc.add_heading('10. Visibilité digitale',1)
for x in ["Accueil avec identité Kaay Niam Food et produits vedettes.","Menu public, prix, horaires, adresse, contacts et promotions.","Boutons Appeler, WhatsApp, Commander et Itinéraire.","Liens vers les réseaux sociaux officiels.","Référencement local autour de Bambey et des principaux produits.","Métadonnées de partage social et images optimisées.","Administration des bannières, textes, horaires et coordonnées."]: bullet(x)

doc.add_heading('11. Architecture technique',1)
add_table(['Composant','Choix retenu'],[
('Backend','Laravel, architecture monolithique.'),
('Interface','Blade et Bootstrap CSS ; JavaScript simple, Alpine.js facultatif.'),
('Base de données','PostgreSQL en développement et en production.'),
('Accès aux données','Eloquent ORM, Query Builder et migrations Laravel.'),
('Authentification','Sessions Laravel ; rôles client, secretary et admin.'),
('Notifications','Laravel Notifications ; diffusion temps réel ou interrogation périodique selon hébergement.'),
('Tâches','Laravel Queues et Laravel Scheduler.'),
('Rapports','Chart.js, exports CSV et PDF.'),
('Fuseau / devise','Africa/Dakar ; XOF.'),
],[1.5,5.15])

doc.add_heading('12. PostgreSQL — règles de conception',1)
for x in ["Montants stockés en entiers XOF ; jamais en float ou double.","Clés étrangères, contraintes NOT NULL, CHECK et UNIQUE appliquées au niveau de la base.","Transactions utilisées pour commande, paiement, changement de statut et opérations multi-tables.","Index sur références, statuts, dates, client, téléphone et identifiants de paiement.","UUID possibles pour les identifiants publics ; référence commerciale lisible de type KNF-20260819-0042.","Sauvegardes automatisées avec pg_dump et procédure de restauration testée.","Encodage UTF-8 et horodatages cohérents avec Africa/Dakar.","Suppression logique ou annulation pour les données métier devant rester auditables."]: bullet(x)

page()
doc.add_heading('13. Modèle de données simplifié',1)
add_table(['Table','Rôle principal'],[
('users','Clients, secrétaire et administrateur ; rôle et authentification.'),
('customer_addresses','Adresses enregistrées par les clients.'),
('categories / products','Catalogue, prix, photos et disponibilité.'),
('product_options','Variantes et suppléments.'),
('orders / order_items','Commandes et prix figés au moment de la commande.'),
('order_status_histories','Chronologie complète des changements de statut.'),
('payments','Tentatives, transactions, moyen, montant et réponse du prestataire.'),
('notifications','Notifications applicatives et état d’envoi.'),
('promotions','Promotions simples et périodes de validité.'),
('settings','Horaires, contacts, adresse et paramètres.'),
('activity_logs','Audit des actions sensibles.'),
],[2.05,4.6])
doc.add_heading('13.1 Données figées dans la commande',2)
doc.add_paragraph("La commande conserve la référence, le client, le nom et le numéro utilisés, l’adresse éventuelle, le mode de récupération, les montants, le moyen de paiement, les statuts, les instructions, le secrétaire validateur, la date de validation et les motifs éventuels. Une modification ultérieure du profil n’altère pas l’historique.")

doc.add_heading('14. Règles de gestion',1)
rules=[
"Seul un client connecté peut confirmer une commande.","Toute commande commence par « En attente de validation ».","Le secrétaire appelle le client avant validation.","La date et l’auteur de la validation sont enregistrés.","Le paiement en ligne est déclenché après validation téléphonique.","Un refus ou une annulation exige un motif.","Une commande n’est jamais supprimée définitivement.","Le prix de chaque article est figé dans la commande.","Toute modification convenue après appel est historisée.","Un paiement numérique est confirmé par le prestataire et non par une capture d’écran.","Seul l’administrateur modifie les prix et rôles.","Un produit indisponible ne peut pas être commandé.","Toute action sensible est journalisée."
]
for r in rules: bullet(r)

doc.add_heading('15. Sécurité et exigences non fonctionnelles',1)
add_table(['Domaine','Exigence'],[
('Sécurité','HTTPS, mots de passe hachés, CSRF, validation serveur, contrôle d’accès, limitation des tentatives et secrets hors code source.'),
('Paiement','Webhook signé, idempotence, contrôle du montant, journalisation et transaction PostgreSQL.'),
('Performance','Pages courantes rapides sur connexion mobile ; images optimisées et requêtes indexées.'),
('Responsive','Priorité aux téléphones, puis tablette et ordinateur.'),
('Sauvegardes','Sauvegarde PostgreSQL quotidienne et restauration testée périodiquement.'),
('Confidentialité','Collecte minimale, consentement et accès limité aux données personnelles.'),
('Traçabilité','Historique des statuts et journal d’activité non modifiable par le secrétaire.'),
('Compatibilité','Navigateurs récents Android, Chrome, Edge, Firefox et Safari.'),
],[1.35,5.3])

doc.add_heading('16. Identité visuelle',1)
add_table(['Élément','Règle'],[
('Nom','Kaay Niam Food, orthographe identique partout.'),
('Slogan','Bon goût • Bonheur • Partage.'),
('Adresse','À côté de la salle Diouf Khéweul Fitness, à Bambey.'),
('Palette','#063D2E, #02291F, #F5A20B et #FFFDF6.'),
('Interface','Contraste fort, boutons orange, structure verte, contenus lisibles à toute taille.'),
('Photographies','Photos réelles des produits, homogènes et optimisées pour le web.'),
],[1.25,5.4])

page()
doc.add_heading('17. MVP recommandé',1)
add_table(['Inclus dans la première version','Évolution ultérieure'],[
('Accueil, menu, prix, horaires et contacts','Livraison avancée et zones dynamiques'),
('Compte client, panier et commande','Compte livreur'),
('Validation téléphonique et notifications','SMS et WhatsApp automatisés'),
('Tableau du secrétaire et statuts','Fidélité et points'),
('Produits, prix et disponibilité','Stocks détaillés et fournisseurs'),
('Paiement espèces et socle Mobile Money','Carte bancaire et autres prestataires'),
('Administration et statistiques','Application mobile native'),
('PostgreSQL, sauvegardes et audit','Multisite'),
],[3.35,3.3])

doc.add_heading('18. Planning indicatif',1)
add_table(['Phase','Durée','Livrable'],[
('Cadrage et maquettes','1 à 2 semaines','Règles, parcours, écrans et backlog validés.'),
('Socle Laravel/PostgreSQL','1 semaine','Authentification, rôles, schéma et déploiement.'),
('Développement MVP','4 à 7 semaines','Espace public, client, secrétaire et administration.'),
('Tests et recette','1 à 2 semaines','Scénarios validés et défauts critiques corrigés.'),
('Formation et lancement','3 à 5 jours','Mise en production et prise en main.'),
],[1.65,1.15,3.85])
doc.add_paragraph("Les durées sont indicatives et dépendent des intégrations de paiement, de l’hébergement, des contenus fournis et des délais de validation.")

doc.add_heading('19. Critères d’acceptation',1)
for x in ["Un client peut créer un compte, composer un panier et confirmer une commande.","Le secrétaire reçoit une notification et peut appeler, valider, modifier ou refuser.","Le client voit l’évolution de sa commande.","Les prix historiques restent inchangés après modification du catalogue.","L’administrateur gère produits, prix, utilisateurs, paramètres et statistiques.","Les rôles empêchent tout accès non autorisé.","Les paiements sont enregistrés sans double traitement.","Les statistiques correspondent aux commandes payées.","La sauvegarde et la restauration PostgreSQL sont démontrées.","L’application fonctionne sur téléphone et ordinateur."]: bullet(x)

doc.add_heading('20. Points à confirmer avant développement',1)
for x in ["Numéros affichés et usage de chacun.","Retrait uniquement ou livraison dès le lancement.","Prestataire Mobile Money et conditions du compte marchand.","Horaires, zones, frais et délai moyen.","Matériel disponible pour le secrétaire.","Contenus, photos et promotions du lancement.","Règles d’annulation après validation.","Budget, date cible et support attendu après lancement."]: bullet(x)

doc.add_heading('21. Validation',1)
doc.add_paragraph("La signature confirme le périmètre, les rôles, le flux de validation téléphonique, les choix techniques et les priorités. Toute évolution modifiant les coûts ou délais devra être formalisée.")
add_table(['Partie','Nom et fonction','Date','Signature'],[
('Kaay Niam Food','','',''),('Équipe de réalisation','','','')
],[1.7,2.35,1.0,1.6])

doc.core_properties.title='Cahier des charges final — Kaay Niam Food'
doc.core_properties.subject='Application Laravel, Bootstrap et PostgreSQL de commande et gestion'
doc.core_properties.author='Kaay Niam Food'
doc.core_properties.keywords='Laravel, PostgreSQL, Bootstrap, fast-food, commande, paiement, Bambey'
doc.save(OUT)
print(OUT.resolve())
