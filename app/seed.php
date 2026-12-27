<?php
// Données reprises du Google Sheet, du site d'origine, du PDF et des documents de spécialité (27/12/2026).
if (!defined('SITE41')) { http_response_code(404); exit; }

return [
    'grades' => [
        ['CC', '', 'sup', 1, 0],
        ['CMD', 'Commandant', 'sup', 2, 0],
        ['V-CMD', 'Vice-Commandant', 'sup', 3, 0],
        ['MJR', 'Major', 'officier', 4, 0],
        ['CPT', 'Capitaine', 'officier', 5, 0],
        ['CPT-2nd', 'Capitaine en second', 'officier', 6, 0],
        ['LTN', 'Lieutenant', 'officier', 7, 0],
        ['S-LTN', 'Sous-lieutenant', 'sousoff', 8, 0],
        ['ADJ-C', 'Adjudant-chef', 'sousoff', 9, 0],
        ['ADJ', 'Adjudant', 'sousoff', 10, 0],
        ['SGT-C', 'Sergent-chef', 'sousoff', 11, 0],
        ['SGT', 'Sergent', 'sousoff', 12, 0],
        ['CPL-C', 'Caporal-chef', 'hdr', 13, 1],
        ['CPL', 'Caporal', 'hdr', 14, 1],
        ['CT-S', '', 'hdr', 15, 1],
        ['CT', '', 'hdr', 16, 0],
        ['GNL', 'Général Jedi', 'jedi', 17, 0],
        ['CMDJ', 'Commandant Jedi', 'jedi', 18, 0],
    ],
    'specialites' => [
        ['Scout Compagnie'],
        ['Hussard Compagnie'],
        ['Médecin'],
        ['ARC Trooper'],
        ['Pilote'],
        ['Officier'],
        ['Jedi'],
        ['Sans Spé'],
        ['Réserve'],
    ],
    'marqueurs' => [
        'RAS',
        'En absence',
        'Promotion interdite',
        'Pas vu depuis longtemps',
        'Chef d\'escouade (officier)',
        'Médecin d\'escouade',
        'Ranger d\'escouade',
        'Scout d\'escouade',
        'Bras droit',
    ],
    'medailles' => [
        ['Médaille du Commandement polyvalent', '1'],
        ['Médaille de la Reconnaissance avancée', '1'],
        ['Ordre de la Garde Verte', '1'],
        ['Citation du Haut Commandement de la 41st', '1'],
        ['Ruban du Service Prolongé', '2'],
        ['Croix de Kashyyyk', '2'],
        ['Insigne de la Fougère', '2'],
        ['Feuille d\'honneur du Conseil Jedi', 'jedi'],
        ['Croix du Soutien Républicain', 'jedi'],
        ['Insigne du Médecin de terrain', '3'],
        ['Croix de l\'Interprète', '3'],
        ['Insigne de la Cohésion Clonique', '3'],
        ['Ruban du Scout', 'ruban'],
        ['Ruban du Hussard', 'ruban'],
        ['Insigne du Conducteur d\'élite', '3'],
        ['Médaille de l\'éclaireur', '3'],
        ['Médaille du terrain hostile', '3'],
    ],
    'membres' => [
        ['matricule' => '1004', 'nom' => 'Gree', 'grade' => 'CC', 'specialite' => null, 'ancien' => 0],
        ['matricule' => '3113', 'nom' => 'Skarn', 'grade' => 'ADJ', 'date_promo' => '2025-10-16', 'specialite' => 'Hussard Compagnie', 'kama' => 1, 'recruteur' => 1, 'formateur_cct' => 1, 'formation_cmd' => 1, 'ancien' => 0],
        ['matricule' => '4060', 'nom' => 'Sixty', 'grade' => 'CC', 'date_promo' => '2026-03-27', 'specialite' => 'Scout Compagnie', 'kama' => 1, 'recruteur' => 1, 'formateur_cct' => 1, 'formation_cmd' => 1, 'ancien' => 0],
        ['matricule' => '5690', 'nom' => 'Léonidas', 'grade' => 'CPL', 'date_promo' => '2026-12-01', 'specialite' => 'Scout Compagnie', 'kama' => 0, 'recruteur' => 0, 'formateur_cct' => 0, 'formation_cmd' => 0, 'ancien' => 0],
        ['matricule' => '1941', 'nom' => 'Rock', 'grade' => 'SGT', 'date_promo' => '2025-07-31', 'specialite' => 'Réserve', 'kama' => 0, 'recruteur' => 1, 'formateur_cct' => 1, 'formation_cmd' => 0, 'ancien' => 0],
        ['matricule' => '4488', 'nom' => 'Spectre', 'grade' => 'CT-S', 'date_promo' => '2026-12-06', 'specialite' => 'Sans Spé', 'kama' => 0, 'recruteur' => 0, 'formateur_cct' => 0, 'formation_cmd' => 0, 'ancien' => 0],
        ['matricule' => '3132', 'nom' => '', 'grade' => 'CT', 'date_promo' => '2026-07-14', 'specialite' => 'Sans Spé', 'kama' => 0, 'recruteur' => 0, 'formateur_cct' => 0, 'formation_cmd' => 0, 'ancien' => 0],
        ['matricule' => '7421', 'nom' => 'Jaguar', 'grade' => 'SGT-C', 'date_promo' => '2026-12-05', 'specialite' => 'Scout Compagnie', 'kama' => 0, 'recruteur' => 1, 'formateur_cct' => 1, 'formation_cmd' => 0, 'ancien' => 0],
        ['matricule' => '3512', 'nom' => '', 'grade' => 'CT-S', 'date_promo' => '2026-11-05', 'specialite' => 'Sans Spé', 'kama' => 0, 'recruteur' => 0, 'formateur_cct' => 0, 'formation_cmd' => 0, 'ancien' => 0],
        ['matricule' => '0154', 'nom' => 'Zid', 'grade' => 'ADJ-C', 'date_promo' => '2026-11-22', 'specialite' => 'Scout Compagnie', 'kama' => 0, 'recruteur' => 1, 'formateur_cct' => 1, 'formation_cmd' => 0, 'ancien' => 0],
        ['matricule' => '1313', 'nom' => 'Akilian', 'grade' => 'SGT', 'date_promo' => '2026-06-05', 'specialite' => 'Réserve', 'kama' => 0, 'recruteur' => 1, 'formateur_cct' => 1, 'formation_cmd' => 0, 'ancien' => 0],
        ['matricule' => '5722', 'nom' => 'Nova', 'grade' => 'SGT-C', 'date_promo' => '2026-11-29', 'specialite' => 'Scout Compagnie', 'kama' => 0, 'recruteur' => 1, 'formateur_cct' => 1, 'formation_cmd' => 0, 'ancien' => 0],
        ['matricule' => '2323', 'nom' => 'Orion', 'grade' => 'CPT-2nd', 'date_promo' => '2026-11-12', 'specialite' => 'ARC Trooper', 'kama' => 1, 'recruteur' => 1, 'formateur_cct' => 1, 'formation_cmd' => 1, 'ancien' => 0],
        ['matricule' => '8162', 'nom' => 'Hook', 'grade' => 'ADJ', 'date_promo' => '2026-06-06', 'specialite' => 'Réserve', 'kama' => 1, 'recruteur' => 1, 'formateur_cct' => 1, 'formation_cmd' => 1, 'ancien' => 0],
        ['matricule' => '3652', 'nom' => 'Crey', 'grade' => 'LTN', 'date_promo' => '2026-11-06', 'specialite' => 'Scout Compagnie', 'kama' => 0, 'recruteur' => 1, 'formateur_cct' => 1, 'formation_cmd' => 1, 'ancien' => 0],
        ['matricule' => '5550', 'nom' => 'Rift', 'grade' => 'CPT', 'date_promo' => '2026-09-26', 'specialite' => 'Hussard Compagnie', 'kama' => 1, 'recruteur' => 1, 'formateur_cct' => 1, 'formation_cmd' => 1, 'ancien' => 0],
        ['matricule' => '2007', 'nom' => 'Starscream', 'grade' => 'CT-S', 'date_promo' => '2026-11-28', 'specialite' => 'Hussard Compagnie', 'kama' => 0, 'recruteur' => 0, 'formateur_cct' => 0, 'formation_cmd' => 0, 'ancien' => 0],
        ['matricule' => '5845', 'nom' => 'Adraas', 'grade' => 'CT-S', 'date_promo' => '2026-12-06', 'specialite' => 'Sans Spé', 'kama' => 0, 'recruteur' => 0, 'formateur_cct' => 0, 'formation_cmd' => 0, 'ancien' => 0],
        ['matricule' => '5898', 'nom' => 'Shade', 'grade' => 'V-CMD', 'date_promo' => '2026-11-27', 'specialite' => 'Scout Compagnie', 'kama' => 1, 'recruteur' => 1, 'formateur_cct' => 1, 'formation_cmd' => 1, 'ancien' => 0],
        ['matricule' => '2625', 'nom' => 'Nerix', 'grade' => 'S-LTN', 'date_promo' => '2026-11-25', 'specialite' => 'Hussard Compagnie', 'kama' => 0, 'recruteur' => 1, 'formateur_cct' => 1, 'formation_cmd' => 0, 'ancien' => 0],
        ['matricule' => null, 'nom' => 'Luvo', 'grade' => 'CMDJ', 'date_promo' => '2026-09-29', 'specialite' => 'Jedi', 'kama' => 0, 'recruteur' => 0, 'formateur_cct' => 1, 'formation_cmd' => 1, 'ancien' => 0, 'jedi_grade' => 'Chevalier', 'jedi_specialite' => 'Sentinelle', 'cours' => 0, 'participation' => 0, 'grappin' => 1, 'jumelles' => 1, 'permis_atrt' => 0, 'permis_barc' => 0, 'jedi_absence' => 0],
        ['matricule' => '1410', 'nom' => 'Neiru', 'grade' => 'CPL', 'date_promo' => '2026-10-29', 'specialite' => 'Hussard Compagnie', 'kama' => 0, 'recruteur' => 0, 'formateur_cct' => 0, 'formation_cmd' => 0, 'ancien' => 0],
        ['matricule' => '8768', 'nom' => 'Dune', 'grade' => 'S-LTN', 'date_promo' => '2026-12-15', 'specialite' => 'Hussard Compagnie', 'kama' => 0, 'recruteur' => 1, 'formateur_cct' => 1, 'formation_cmd' => 0, 'ancien' => 0],
        ['matricule' => '5531', 'nom' => 'Alaus', 'grade' => 'CPL', 'date_promo' => '2026-11-12', 'specialite' => 'Scout Compagnie', 'kama' => 0, 'recruteur' => 0, 'formateur_cct' => 0, 'formation_cmd' => 0, 'ancien' => 0],
        ['matricule' => '4970', 'nom' => '', 'grade' => 'CT-S', 'date_promo' => '2026-12-12', 'specialite' => 'Scout Compagnie', 'kama' => 0, 'recruteur' => 0, 'formateur_cct' => 0, 'formation_cmd' => 0, 'ancien' => 0],
        ['matricule' => '1804', 'nom' => 'Atréide', 'ancien' => 1],
        ['matricule' => '3333', 'nom' => 'Rox', 'ancien' => 1],
        ['matricule' => '5551', 'nom' => 'Drift', 'ancien' => 1],
    ],
    'decorations' => [
        ['1804', 'Médaille du Commandement polyvalent', 1],
        ['1804', 'Médaille de la Reconnaissance avancée', 1],
        ['1804', 'Ordre de la Garde Verte', 1],
        ['1804', 'Citation du Haut Commandement de la 41st', 1],
        ['1804', 'Ruban du Service Prolongé', 1],
        ['1804', 'Croix de Kashyyyk', 1],
        ['1804', 'Insigne de la Fougère', 1],
        ['1804', 'Insigne du Médecin de terrain', 1],
        ['1804', 'Croix de l\'Interprète', 1],
        ['1804', 'Insigne de la Cohésion Clonique', 1],
        ['1804', 'Ruban du Scout', 1],
        ['1804', 'Ruban du Hussard', 1],
        ['1804', 'Insigne du Conducteur d\'élite', 1],
        ['4060', 'Médaille du Commandement polyvalent', 1],
        ['4060', 'Médaille de la Reconnaissance avancée', 1],
        ['4060', 'Ordre de la Garde Verte', 1],
        ['4060', 'Citation du Haut Commandement de la 41st', 1],
        ['4060', 'Ruban du Service Prolongé', 1],
        ['4060', 'Croix de Kashyyyk', 1],
        ['4060', 'Insigne de la Fougère', 1],
        ['4060', 'Insigne du Médecin de terrain', 1],
        ['4060', 'Croix de l\'Interprète', 1],
        ['4060', 'Insigne de la Cohésion Clonique', 1],
        ['4060', 'Ruban du Scout', 1],
        ['4060', 'Ruban du Hussard', 1],
        ['4060', 'Insigne du Conducteur d\'élite', 1],
        ['4060', 'Médaille de l\'éclaireur', 1],
        ['4060', 'Médaille du terrain hostile', 1],
        ['8768', 'Croix de Kashyyyk', 1],
        ['8768', 'Ruban du Hussard', 2],
        ['7421', 'Ruban du Service Prolongé', 1],
        ['7421', 'Ruban du Hussard', 2],
        ['1410', 'Ruban du Hussard', 1],
        ['0154', 'Ruban du Scout', 1],
        ['1313', 'Ruban du Service Prolongé', 1],
        ['2323', 'Ruban du Service Prolongé', 1],
        ['2323', 'Insigne de la Cohésion Clonique', 1],
        ['2323', 'Ruban du Hussard', 1],
        ['2323', 'Médaille de l\'éclaireur', 1],
        ['2323', 'Médaille du terrain hostile', 1],
        ['8162', 'Insigne du Médecin de terrain', 1],
        ['8162', 'Insigne de la Cohésion Clonique', 1],
        ['3652', 'Ruban du Service Prolongé', 1],
        ['3652', 'Croix de Kashyyyk', 1],
        ['3652', 'Insigne du Médecin de terrain', 1],
        ['3652', 'Insigne de la Cohésion Clonique', 1],
        ['3652', 'Médaille de l\'éclaireur', 1],
        ['3652', 'Médaille du terrain hostile', 1],
        ['5550', 'Ruban du Service Prolongé', 1],
        ['5550', 'Croix de Kashyyyk', 1],
        ['5550', 'Insigne du Médecin de terrain', 1],
        ['5550', 'Insigne de la Cohésion Clonique', 1],
        ['5550', 'Ruban du Hussard', 1],
        ['5550', 'Médaille de l\'éclaireur', 1],
        ['5550', 'Médaille du terrain hostile', 1],
        ['5898', 'Médaille du Commandement polyvalent', 1],
        ['5898', 'Médaille de la Reconnaissance avancée', 1],
        ['5898', 'Ordre de la Garde Verte', 1],
        ['5898', 'Citation du Haut Commandement de la 41st', 1],
        ['5898', 'Ruban du Service Prolongé', 1],
        ['5898', 'Croix de Kashyyyk', 1],
        ['5898', 'Insigne de la Fougère', 1],
        ['5898', 'Feuille d\'honneur du Conseil Jedi', 1],
        ['5898', 'Croix du Soutien Républicain', 1],
        ['5898', 'Croix de l\'Interprète', 1],
        ['5898', 'Insigne de la Cohésion Clonique', 1],
        ['5898', 'Ruban du Scout', 4],
        ['5898', 'Ruban du Hussard', 1],
        ['5898', 'Insigne du Conducteur d\'élite', 1],
        ['5898', 'Médaille de l\'éclaireur', 1],
        ['5898', 'Médaille du terrain hostile', 1],
        ['2625', 'Ruban du Service Prolongé', 1],
        ['2625', 'Insigne de la Cohésion Clonique', 1],
        ['2625', 'Ruban du Hussard', 2],
        ['2625', 'Médaille de l\'éclaireur', 1],
        ['2625', 'Médaille du terrain hostile', 1],
        ['Luvo', 'Croix du Soutien Républicain', 1],
        ['5551', 'Ruban du Service Prolongé', 1],
        ['5551', 'Insigne de la Cohésion Clonique', 1],
        ['5551', 'Médaille de l\'éclaireur', 1],
        ['5551', 'Médaille du terrain hostile', 1],
    ],
    'reserves' => [
        ['1941'],
        ['3113'],
        ['8162'],
        ['1313'],
    ],
    'postes' => [
        ['em', 'CC', 'cmd_legion', 'Commandant de la légion', '1004', 0],
        ['em', 'V-CMD', 'second', 'Commandant en second', '5898', 0],
        ['em', 'MJR', 'oe_legion', 'Officier exécutif de la légion', null, 0],
        ['sout_cmd', 'CPT', 'co', 'Officier de commandement', '4060', 1],
        ['sout_cmd', 'LTN', 'oe_cie', 'Officier exécutif', '3652', 0],
        ['scout', 'S-LTN', 'chef', 'Chef de section', null, 0],
        ['scout', 'ADJ-C', 'adjoint', 'Adjoint chef de section', '0154', 0],
        ['scout', 'SGT-C', 'adjoint', 'Adjoint chef de section', null, 0],
        ['scout', 'SGT-C', 'groupe', 'Responsable de groupe', null, 0],
        ['scout', 'SGT', 'groupe', 'Responsable de groupe', null, 0],
        ['scout', 'CPL-C', 'soldat', 'Soldat', '5722', 0],
        ['scout', 'CPL', 'soldat', 'Soldat', '5531', 0],
        ['scout', 'CT-S', 'soldat', 'Soldat', '5690', 0],
        ['scout', 'CT-S', 'soldat', 'Soldat', null, 0],
        ['scout', 'CT-S', 'soldat', 'Soldat', null, 0],
        ['scout', 'CT-S', 'soldat', 'Soldat', null, 0],
        ['med', 'S-LTN', 'chef', 'Chef de section', null, 0],
        ['med', 'ADJ-C', 'adjoint', 'Adjoint chef de section', null, 0],
        ['med', 'SGT-C', 'groupe', 'Responsable de groupe', null, 0],
        ['med', 'CPL-C', 'soldat', 'Soldat', null, 0],
        ['med', 'CPL-C', 'soldat', 'Soldat', null, 0],
        ['med', 'CPL', 'soldat', 'Soldat', null, 0],
        ['med', 'CT-S', 'soldat', 'Soldat', null, 0],
        ['ass_cmd', 'CPT', 'co', 'Officier de commandement', '5550', 0],
        ['ass_cmd', 'CPT-2nd', 'oe_cie', 'Officier exécutif', '2323', 1],
        ['hussard', 'S-LTN', 'chef', 'Chef de section', '2625', 0],
        ['hussard', 'ADJ', 'adjoint', 'Adjoint chef de section', '8768', 0],
        ['hussard', 'ADJ', 'adjoint', 'Adjoint chef de section', null, 0],
        ['hussard', 'SGT-C', 'groupe', 'Responsable de groupe', '7421', 0],
        ['hussard', 'SGT', 'groupe', 'Responsable de groupe', null, 0],
        ['hussard', 'CPL', 'soldat', 'Soldat', '1410', 0],
        ['hussard', 'CPL', 'soldat', 'Soldat', '1313', 0],
        ['hussard', 'CT-S', 'soldat', 'Soldat', '2007', 0],
        ['hussard', 'CT-S', 'soldat', 'Soldat', null, 0],
        ['hussard', 'CT-S', 'soldat', 'Soldat', null, 0],
        ['hussard', 'CT-S', 'soldat', 'Soldat', null, 0],
        ['reg', 'SGT', 'chef', 'Chef de section', null, 0],
        ['reg', 'CPL', 'groupe', 'Responsable de groupe', null, 0],
        ['reg', 'CPL', 'soldat', 'Soldat', null, 0],
        ['reg', 'CT', 'soldat', 'Soldat', '3132', 0],
        ['reg', 'CT', 'soldat', 'Soldat', null, 0],
        ['reg', 'CT', 'soldat', 'Soldat', null, 0],
        ['reg', 'CT', 'soldat', 'Soldat', null, 0],
        ['arc', 'CPT-2nd', 'chef', 'Chef de section', '2323', 0],
        ['arc', 'S-LTN', 'adjoint', 'Adjoint chef de section', null, 0],
        ['jedi', 'GNL', 'jedi', 'Général Jedi', null, 0],
        ['jedi', 'CMDJ', 'jedi', 'Commandant Jedi', 'Luvo', 0],
    ],
    'unites' => [
        ['em', 'État-major de la légion', 'em', null, null, 'Direction et supervision générale.'],
        ['sout_cmd', 'Compagnie de soutien', 'compagnie', null, null, ''],
        ['scout', 'Section de soutien', 'section', 'sout_cmd', 'Scout Compagnie', 'Spécialisation Scout'],
        ['med', 'Section médicale', 'section', 'sout_cmd', 'Médecin', 'Spécialisation médicale'],
        ['ass_cmd', 'Compagnie d\'assaut', 'compagnie', null, null, ''],
        ['hussard', 'Section des spartiates', 'section', 'ass_cmd', 'Hussard Compagnie', 'Spécialisation Hussard'],
        ['reg', 'Section régulière', 'section', 'ass_cmd', 'Sans Spé', 'Unités sans spécialisation'],
        ['arc', 'Brigades spéciales (ARC)', 'detachement', null, 'ARC Trooper', 'Élite de la légion en expertise et en spécialisation.'],
        ['jedi', 'Ordre Jedi', 'detachement', null, 'Jedi', 'Conseillers du commandement.'],
    ],
    'fiches_poste' => [
        ['État-major', 'Légion', 'Commandant de la légion', 'Autorité suprême de la 41st. Responsable de son fonctionnement, de son organisation et de son évolution.', 'Définit les orientations et les objectifs.
Nomme, promeut ou relève les responsables.
Décide des réformes et représente la légion auprès de la communauté.'],
        ['État-major', 'Légion', 'Commandant en second', 'Assiste le commandant et peut recevoir toute mission relevant de ses prérogatives.', 'Absence officielle inscrite au registre : il exerce toute l\'autorité du commandant.
Simple absence ponctuelle : aucun transfert d\'autorité.
En cas de désaccord, la décision du commandant prévaut.'],
        ['État-major', 'Légion', 'Officier exécutif de la légion', 'Fait le lien entre l\'état-major et les compagnies.', 'Transmet les directives et centralise les rapports des compagnies.
Peut promouvoir les membres des sections avec l\'accord du responsable de leur compagnie.
Ne peut pas nommer seul quelqu\'un à un poste de responsabilité.'],
        ['Compagnies', 'Compagnie', 'Officier de commandement', 'Responsable principal de sa compagnie et autorité de référence pour la spécialisation.', 'Affecte les membres aux sections de sa compagnie.
Suit les responsables placés sous son commandement.
Ne nomme pas seul un chef de section ou un officier exécutif : il faut l\'accord d\'au moins un membre de l\'état-major.'],
        ['Compagnies', 'Compagnie', 'Officier exécutif de compagnie', 'Assiste l\'officier de commandement et a les mêmes prérogatives, présent ou absent.', 'Prend des décisions de manière autonome.
Doit respecter les directives de l\'officier de commandement.
En cas de désaccord, l\'officier de commandement l\'emporte.'],
        ['Sections', 'Section', 'Chef de section', 'Responsable principal de la spécialisation et référent des membres de sa section. C\'est ton premier interlocuteur.', 'Tient à jour les documents de sa spécialisation.
Organise les formations, les entraînements et les remises à niveau.
Fixe les conditions d\'incorporation et peut organiser des épreuves de recrutement, dont le barème est validé par les officiers de compagnie.
Promeut de CT-S à CPL-C de sa propre autorité.'],
        ['Sections', 'Section', 'Adjoint au chef de section', 'Assiste le chef de section et assure la continuité de la section quand il le faut.', 'Participe au suivi de la formation et de la progression.
Fait remonter au chef les difficultés des membres.
Promeut de CT-S à CPL-C.
N\'attribue ni médailles ni titres.'],
        ['Sections', 'Section', 'Soldat', 'Membre affecté à une section, sous l\'autorité de son chef de section et de son adjoint.', 'Maîtrise les compétences fondamentales de sa spécialisation.
Suit les formations et respecte les procédures.
Signale ses difficultés à ses supérieurs.'],
        ['Détachements particuliers', 'Détachement', 'Brigades spéciales (ARC)', 'L\'élite du régiment en compétences et en expertise. Aucune prérogative de gestion des effectifs.', 'Droit de regard sur les formations de toutes les sections.
Peuvent formuler des observations, demander une révision et conseiller les responsables.
Ne peuvent pas imposer de modification. En cas de désaccord, l\'état-major arbitre.'],
        ['Détachements particuliers', 'Détachement', 'Ordre Jedi', 'Conseillers importants du commandement. Aucun pouvoir sur les compagnies, les affectations ou les sections.', 'Les Généraux Jedi et Commandants Jedi peuvent promouvoir dans toute la légion.
Pas de promotion au-dessus du grade correspondant au poste réellement occupé.
Dérogation possible uniquement par décision exceptionnelle du commandement.'],
    ],
    'codes_radio' => [
        ['Communication radio', '10-1', 'Mauvaise réception.'],
        ['Communication radio', '10-2', 'Répétez la dernière transmission.'],
        ['Communication radio', '10-3', 'Non / Négatif.'],
        ['Communication radio', '10-4', 'Affirmatif / Reçu.'],
        ['Communication radio', '10-5', 'Occupé / Patientez.'],
        ['Communication radio', '10-6', 'À l\'écoute (suit un 10-5).'],
        ['Communication radio', '10-7', 'À toutes les unités, passez sur le canal…'],
        ['Communication opérationnelle', '10-20', 'Localisation des unités.'],
        ['Communication opérationnelle', '10-21', 'Arrivée à l\'objectif.'],
        ['Communication opérationnelle', '10-22', 'Objectif accompli.'],
        ['Communication opérationnelle', '10-24', 'Rendez-vous sur / à…'],
        ['Communication opérationnelle', '10-25', 'Formation d\'un périmètre de sécurité.'],
        ['Communication opérationnelle', '10-26', 'Ordre annulé.'],
        ['Communication opérationnelle', '10-27', 'Rapport de situation.'],
        ['Communication opérationnelle', '10-30', 'Demande d\'assistance médicale (Code 1 ou 2).'],
        ['Communication opérationnelle', '10-31', 'Annulation de la demande d\'assistance médicale.'],
        ['Communication opérationnelle', '10-32', 'Demande…'],
        ['Communication opérationnelle', '10-00', 'Officier 41st à terre ! La délégation du commandement s\'effectue par ordre hiérarchique.'],
        ['Communication opérationnelle', '10-35', 'Combat engagé !'],
        ['Communication opérationnelle', '10-36', 'Unité ennemie intelligente (jouée par un staff ou un joueur).'],
        ['Codes d\'état', '10-60', 'Hors service / Départ au mess.'],
        ['Codes d\'état', '10-61', 'En service.'],
        ['Codes d\'urgence médicale', 'Code 1', 'Pas d\'urgence (saignement, fracture).'],
        ['Codes d\'urgence médicale', 'Code 2', 'Urgence immédiate (mort, bactérie, overdose).'],
        ['Alphabet militaire', 'A', 'Alfa'],
        ['Alphabet militaire', 'B', 'Bravo'],
        ['Alphabet militaire', 'C', 'Charlie'],
        ['Alphabet militaire', 'D', 'Delta'],
        ['Alphabet militaire', 'E', 'Echo'],
        ['Alphabet militaire', 'F', 'Foxtrot'],
        ['Alphabet militaire', 'G', 'Golf'],
        ['Alphabet militaire', 'H', 'Hotel'],
        ['Alphabet militaire', 'I', 'India'],
        ['Alphabet militaire', 'J', 'Juliett'],
        ['Alphabet militaire', 'K', 'Kilo'],
        ['Alphabet militaire', 'L', 'Lima'],
        ['Alphabet militaire', 'M', 'Mike'],
        ['Alphabet militaire', 'N', 'November'],
        ['Alphabet militaire', 'O', 'Oscar'],
        ['Alphabet militaire', 'P', 'Papa'],
        ['Alphabet militaire', 'Q', 'Quebec'],
        ['Alphabet militaire', 'R', 'Romeo'],
        ['Alphabet militaire', 'S', 'Sierra'],
        ['Alphabet militaire', 'T', 'Tango'],
        ['Alphabet militaire', 'U', 'Uniform'],
        ['Alphabet militaire', 'V', 'Victor'],
        ['Alphabet militaire', 'W', 'Whiskey'],
        ['Alphabet militaire', 'X', 'X-ray'],
        ['Alphabet militaire', 'Y', 'Yankee'],
        ['Alphabet militaire', 'Z', 'Zulu'],
    ],
    'blocs' => [
        ['accueil_intro', 'Accueil : présentation', 'Tu viens d\'arriver. Ce guide t\'explique comment la légion est organisée, ce que fait chaque poste et à qui t\'adresser.'],
        ['accueil_attendu', 'Ce qu\'on attend d\'un soldat', '- Connaître et maîtriser les compétences fondamentales de ta spécialisation.
- Respecter les directives et les procédures de ta section.
- Participer aux formations et aux activités qui maintiennent tes compétences.
- Respecter la hiérarchie et les directives de tes supérieurs.
- Préserver l\'image, la réputation et les valeurs de ta section et de la 41st.
- Signaler à tes supérieurs toute difficulté rencontrée dans l\'exercice de tes fonctions.'],
        ['accueil_regles', 'Trois règles à retenir', '- Tu passes par la chaîne de commandement : ton chef de section et son adjoint d\'abord, puis les officiers de ta compagnie, puis l\'état-major.
- Si deux responsables se contredisent dans un même domaine, c\'est le supérieur hiérarchique qui tranche.
- Si le règlement intérieur et les dispositions sur les postes se contredisent, le règlement intérieur l\'emporte.'],
        ['organisation', 'Comment ça fonctionne', '- **L\'état-major** dirige et supervise toute la légion.
- **Les compagnies** encadrent et gèrent les effectifs qui leur sont rattachés.
- **Les sections** gèrent et développent chacune une spécialisation.
- **Les détachements particuliers** (ARC et Ordre Jedi) ne dépendent d\'aucune compagnie. Ils répondent directement à l\'état-major et leurs prérogatives valent pour toute la légion.
- Chaque responsable a l\'autorité de son poste, pas plus. Personne ne peut s\'attribuer des pouvoirs qui ne relèvent pas de ses fonctions.'],
        ['postes_exemple', 'Limite des promotions Jedi', '**Exemple.** Un membre de l\'Ordre Jedi ne peut pas promouvoir un soldat sergent tant que celui-ci n\'a pas été nommé adjoint au chef de section au minimum.'],
    ],
    'documents' => [
        ['titre' => 'Manuel Scout', 'specialite' => 'Scout Compagnie', 'corps' => '*Par 2909 Tik*

[image:0|Emblème de la 41st]

## Fonctions et Prérogatives du scout

Le scout est un élément spécialisé dans la reconnaissance et au tir longue distance . Rattaché au peloton de reconnaissance, il opère sous l’autorité tactique du commandant de mission 41st ou l\'Officier Jedi désigné.

Les scouts sont formés pour opérer en autonomie, puis réarticuler les renseignements vers la chaîne de commandement.

**Le scout à deux missions principales** qu\'il doit effectuer avec furtivité : *l\'acquisition de renseignement exploitable* et *neutraliser des menaces à longue portée.*

Ces deux missions s\'articulent sous plusieurs actions menaient par la Scout Company :

**Reconnaissance avancée** → cartographier les approches ennemies, identifier itinéraires et embuscades.

**Acquisition de cibles** → repérer et marquer cibles prioritaires (infrastructure séparatistes, tourelles ennemies, VIP ) pour l’artillerie, les Jedi ou autres.

**Neutralisation sélective** → mise hors d’état de nuire des menaces haute valeur (snipers ennemis, officiers ennemis, l\'artillerie ennemies) via le TP/CS.

**Protection de force** → assurer la couverture du mouvement des unités, la sécurité des convois et la protection rapprochée lors d’opérations sensibles, notamment via le mise en place de CS lors de certains évènements (négociation, meeting, visite officielle).

**Renseignement**  → collecte de données sur des zones avancées pour exploitation par les unités.

## Engagement et Responsabilité

Les scouts opèrent principalement en phase avancée et flanc, à portée de transmission sécurisée mais souvent hors du champ d’action direct du peloton.

Les scouts exercent **initiative locale**, c\'est-à-dire un déplacement dynamique, adaptation des positions et manœuvres furtives sans nécessité de micro-autorisation.

**Cependant les engagements directs contre des forces supérieures ou des objectifs à haute valeur stratégique** **nécessitent autorisation** (ordre du Team Leader, Commandant ou du Jedi présent). Les neutralisations d’urgence sont autorisées pour prévenir pertes amies immédiates.

### Les Ordres d\'engagement

*Ordonné par Lead 41st , Scout Leader, Commandant de Mission*

**Tir sur Riposte** → Répondre uniquement aux tirs directs et menaces immédiates avec force proportionnée.

**Ordre de Contention** → Neutraliser et empêcher tout mouvement ennemi dans une zone définie avec usage de force nécessaire pour interdire l’accès.

**Engagement de haute valeur / Tir de précision** → Autorise le TP à engager une cible HVT (commandant ennemi par exemple) avec annonce d’un clear shot au préalable par le tireur.

**Contre-tireur** → Mise en place d’un CS, autorise les actions de traque et neutralisation de snipers, priorité à la discrétion et l’élimination rapide.

**Ordre de Protection VIP** → Tous les moyens disponibles pour assurer la sécurité du VIP , seuil d’autorisation abaissé pour l’emploi de la force létale si la menace est directe.

## Équipement du Scout

Le scout de la 41st porte une **armure Phase II allégée** (plaques amovibles) pour mobilité, complétée d’un **poncho camouflage** ( a mettre que si nécessaire) et de voiles thermiques pour réduire les signatures visuelle ; casque avec une visière offrant une meilleurs visibilité, intégré avec cryptocomlink, gants et bottes d’infiltration silencieuses, et pochettes modulaires pour cellules et kit médical.

[image:1|Tenue du Scout]

### Les armes et outils

### Fusil de précision — DC-15X

Fusil longue portée conçu autant pour tirer que pour observer : sa lunette holographique adaptative intègre télémétrie,  stabilisation gyroscopique et enregistrement vidéo.  En reconnaissance, le DC-15X sert d’outil d’observation le tireur peut verrouiller une cible, mesurer la distance/altitude.

[image:2|DC-15X]

### Arme secondaire — DC-17

Pistolet/carbine compact et polyvalent destiné aux engagements rapprochés et aux situations d’exfiltration. Le DC-17 se distingue par sa cadence contrôlée, sa précision à courte portée et offre une solution rapide pour les combats rapprochés.

[image:3|DC-17]

### Grenades sonar

Dispositifs de détection non-létaux lançables : à l’impact elles émettent une impulsion sonar/énergétique qui cartographie instantanément mouvements, positions dans un rayon défini. Tactiquement on les lance en bordure d’un secteur suspect pour forcer la révélation d’embuscades (snipers, infanterie ect). A utiliser avec prudence car l’impulsion signale temporairement la présence des scouts.

### Macrobinoculaires

Outil d’observation mobile : grossissements variables, modes jour/nuit et filtre IR. Permettent l’identification visuelle, l’estimation de distance et le marquage manuel d’un point d’intérêt (balise visuelle ou code).

## Équipe d’acquisition et d’intervention de précision — TP / CS / Spotter

**Tireur de précision (TP)**
Le TP est le spécialiste du tir longue portée et de l’observation embarquée. Armé du **DC-15X**, il utilise sa lunette holographique pour verrouiller des cibles, mesurer la distance et enregistrer des images avant d’engager. Son rôle combine patience, précision et discrétion : préparer la position, synchroniser la visée avec le spotter, attendre l’autorisation puis tirer et se repositionner rapidement. En cas de contact rapproché, il bascule sur son **DC-17**.

**Contre-sniper (CS)**
Le CS se concentre sur la détection et la neutralisation des snipers ennemis. Il emploie les **hauteurs** et les jumelles pour révéler et confirmer les emplacements embusqués, puis mène l’approche ou coordonne l’élimination. Sa priorité est la protection des troupes et des VIP.

**Spotter / Observateur**
Le spotter est l’œil et le cerveau du binôme : il détecte, calcule les distances et fournit les corrections de tir. Avec les **jumelles**, il valide les cibles, transmet les coordonnées. Il reste en liaison constante avec le TP/CS et le Leader pour confirmer les tirs et suivre l’évolution de la cible.', 'fichiers' => [['scout-embleme.webp', 'image/webp'], ['scout-tenue.webp', 'image/webp'], ['scout-dc15x.webp', 'image/webp'], ['scout-dc17.webp', 'image/webp'], ['Manuel Scout - 41st.pdf', 'application/pdf']]],
        ['titre' => 'Document Hussard', 'specialite' => 'Hussard Compagnie', 'corps' => '## N°1 Hussard

Le Hussard de la 41st constitue une unité d’infanterie légère spécialisée, conçue pour évoluer avec rapidité, autonomie et précision dans des environnements instables ou hostiles. Sa doctrine repose sur la mobilité, la discrétion et l’adaptabilité, ce qui en fait un élément clé dans les phases initiales d’un engagement militaire.

Sa mission principale est la reconnaissance avancée. Les Hussards sont souvent déployés bien en amont des forces principales afin de collecter des renseignements essentiels : mouvements ennemis, topographie du terrain, points faibles des défenses adverses ou encore présence de civils. Cette capacité à opérer en territoire potentiellement contrôlé par l’ennemi exige une excellente maîtrise de la furtivité, de l’observation et de la communication sécurisée. Chaque opérateur est formé à analyser rapidement une situation et à transmettre des informations exploitables en temps réel.

En parallèle, l’unité excelle dans le combat rapproché. Contrairement aux unités lourdes, les Hussards privilégient des engagements rapides, précis et souvent à courte distance. Ils sont entraînés aux techniques de combat urbain, aux interventions dans des espaces confinés, ainsi qu’aux actions de neutralisation ciblée. Leur équipement est généralement allégé pour favoriser la vitesse d’exécution, sans compromettre leur efficacité létale.

Une autre dimension essentielle de leur rôle réside dans l’entraînement et l’encadrement de forces irrégulières. Les Hussards peuvent être amenés à collaborer avec des milices locales, des groupes de résistance ou des alliés non conventionnels. Dans ce cadre, ils transmettent des compétences tactiques, assurent la coordination des actions et contribuent à structurer ces forces pour qu’elles deviennent opérationnelles et cohérentes sur le terrain. Cela demande non seulement une expertise militaire, mais aussi des capacités pédagogiques et une compréhension fine des contextes culturels et politiques.

Enfin, le Hussard de la 41st joue un rôle crucial d’appui aux troupes de première ligne. Il agit comme un multiplicateur de force, capable d’ouvrir des voies, de sécuriser des zones sensibles ou de mener des actions de harcèlement pour désorganiser l’adversaire avant un assaut majeur. Sa présence permet aux unités principales d’évoluer avec une meilleure connaissance du terrain et une réduction des risques.

En somme, cette unité incarne une force agile et polyvalente, opérant souvent dans l’ombre mais dont l’impact stratégique est déterminant. Sa capacité à intervenir rapidement, à s’adapter à des missions variées et à agir avec précision en fait un atout indispensable dans les opérations modernes.

## N°2 Hiérarchie

Au sein des Hussards de la 41st, la hiérarchie est pensée pour garantir une chaîne de commandement rapide, efficace et adaptée aux opérations de reconnaissance avancée et de combat rapproché. Chaque grade possède un rôle précis, allant du commandement stratégique jusqu’à l’exécution directe des missions sur le terrain. Cette structure permet à l’unité de rester mobile tout en conservant une excellente coordination pendant les engagements.

Depuis le 18 décembre 2026, les Hussards forment la section des spartiates, rattachée à la compagnie d’assaut. Les titulaires de chaque poste sont indiqués sur la page Organisation.

### Officiers de la compagnie d’assaut

L’officier de commandement est le responsable principal de la compagnie et son autorité de référence en matière de spécialisation. L’officier exécutif l’assiste avec les mêmes prérogatives. En cas de désaccord, l’avis de l’officier de commandement prévaut.

- ils affectent les membres aux sections de la compagnie ;
- ils suivent les unités, leur progression et leur formation ;
- ils valident les épreuves de recrutement de la section ;
- ils font la liaison entre l’état-major et la section.

### Chef de section

Le chef de section est le responsable principal de la spécialisation Hussard et le référent des membres de sa section.

- il tient à jour les documents de la spécialisation ;
- il organise les formations, les entraînements et les remises à niveau ;
- il fixe les conditions d’incorporation et organise les épreuves de recrutement ;
- il promeut les membres de sa section de CT-S à CPL-C.

### Adjoint au chef de section

L’adjoint assiste le chef de section et assure la continuité de la section lorsque c’est nécessaire.

- il participe au suivi de la formation et de la progression ;
- il fait remonter au chef de section les difficultés des membres ;
- il promeut les membres de sa section de CT-S à CPL-C.

### Responsable de groupe

Le poste figure à l’organigramme de la section, entre l’adjoint et les soldats.

### Soldat

Le soldat est placé sous l’autorité du chef de section et de son adjoint.

- il maîtrise les compétences fondamentales de sa spécialisation ;
- il respecte les directives et les procédures de sa section ;
- il participe aux formations et aux activités ;
- il signale à ses supérieurs toute difficulté rencontrée.

### Une hiérarchie fondée sur l’expérience et la confiance

Chez les Hussards de la 41st, les grades ne représentent pas seulement un niveau d’autorité, mais aussi un niveau d’expérience opérationnelle. Chaque promotion est obtenue grâce :

- aux performances en mission ;
- à la maîtrise tactique ;
- à la discipline ;
- à la capacité de survie ;
- à l’esprit d’équipe.

Dans une unité spécialisée où chaque homme dépend des autres pour survivre, la confiance entre les grades est essentielle. Les Hussards ne forment pas simplement une chaîne de commandement classique : ils constituent une force soudée où chaque opérateur joue un rôle indispensable dans la réussite des missions.

## N°3 équipement

### DC-15S

[image:0|DC-15S]

### SB-2

[image:1|SB-2]

### Dual DC-17

[image:2|Dual DC-17]

### Sonar grenade

[image:3|Sonar grenade]

### Class-A Thermal Detonator

[image:4|Class-A Thermal Detonator]

### Tenue Hussard

[image:5|Tenue Hussard]

## N°4 véhicule

L’ ATRT (All Terrain Recon Transport) est un marcheur léger, rapide, mobile et capable d’évoluer sur des terrains difficiles, il sert principalement à la reconnaissance, à l’escorte et à l’appui rapproché de l’infanterie clone. Contrairement aux imposants AT-TE ou AT-AT, l’AT-RT privilégie la vitesse et l’agilité plutôt que le blindage lourd. Plusieurs variantes existent selon les missions confiées aux unités clones.

### L’AT-RT standard

L’AT-RT basique est la version la plus répandue au sein des forces clones.

Armé d’un canon laser léger monté à l’avant, il est conçu pour les missions de reconnaissance avancée et d’escorte rapide. Son rôle principal est d’ouvrir la voie aux troupes, surveiller les mouvements ennemis et intervenir rapidement contre des cibles légères.

Grâce à ses longues jambes mécaniques, l’AT-RT peut traverser des terrains accidentés impossibles d’accès pour les véhicules classiques. Il peut progresser dans des jungles, des ruines urbaines, des marécages ou des zones montagneuses tout en maintenant une excellente mobilité.

Cette capacité en fait un outil extrêmement précieux pour les unités d’infanterie légère comme les éclaireurs clones.

Le pilote bénéficie d’une excellente visibilité sur le champ de bataille, ce qui permet une réaction rapide face aux embuscades.

Cependant, cette version possède un blindage relativement limité. L’AT-RT standard dépend donc davantage de sa vitesse, de sa maniabilité et de la compétence de son pilote que de sa résistance brute.

[image:6|AT-RT standard, vu de face]

Dans de nombreuses campagnes de la guerre des clones, cette variante est utilisée pour :

- la reconnaissance avancée ;
- les patrouilles rapides ;
- l’appui léger de l’infanterie ;
- la poursuite de droïdes en retraite ;
- la sécurisation de zones sensibles.

[image:7|AT-RT standard, vu de profil]

### L’AT-RT rotatif équipé du Z-6

Cette variante remplace l’armement laser standard par un canon rotatif Z-6, une arme lourde à cadence de tir extrêmement élevée. Ce modèle transforme l’AT-RT en véritable plateforme de suppression mobile capable de saturer une zone entière de tirs.

Le Z-6 est particulièrement efficace contre :

- les groupes massifs de droïdes B1 ;
- les positions retranchées ;
- les unités d’infanterie ennemies ;
- les embuscades urbaines ;
- les attaques surprises à courte portée.

[image:8|AT-RT Z-6, vu de face]

Grâce à cette puissance de feu, l’AT-RT rotatif joue souvent un rôle d’appui direct pour les troupes de première ligne. Lorsqu’une escouade clone avance dans une rue étroite ou tente de franchir une position ennemie, l’AT-RT Z-6 peut fournir un rideau de feu continu permettant aux soldats de progresser sous couverture.

Cette variante est redoutée dans les combats urbains et les jungles denses, où la visibilité réduite favorise les engagements rapprochés. Le volume de tirs produit par le Z-6 peut désorganiser complètement une formation ennemie en quelques secondes.

Cependant, cette puissance a un coût :

- la consommation énergétique est beaucoup plus importante ;
- la précision diminue lors des tirs prolongés ;
- le poids supplémentaire réduit légèrement la mobilité du marcheur.

Malgré cela, de nombreuses unités clones apprécient cette version pour sa capacité à retourner rapidement une situation critique grâce à une supériorité de feu écrasante.

[image:9|AT-RT Z-6, vu de profil]

### L’AT-RT lance-flammes

L’AT-RT lance-flammes est la variante la plus brutale et la plus intimidante du marcheur léger clone. Conçu pour le combat rapproché et la destruction de positions fortifiées, il est équipé d’un projecteur incendiaire capable de déverser un flux continu de feu sur ses cibles.

Cette version est principalement utilisée dans :

- les bunkers ;
- les tranchées ;
- les tunnels ;
- les installations souterraines ;
- les zones infestées ou fortement retranchées.

[image:10|AT-RT lance-flammes, vu de face]

Le lance-flammes possède un impact psychologique énorme. Même les droïdes de combat, pourtant dépourvus de peur, peuvent voir leurs systèmes rapidement détruits par la chaleur intense.

Quant aux ennemis organiques, l’effet est souvent dévastateur, tant physiquement que moralement.

L’AT-RT incendiaire excelle particulièrement dans les combats où l’ennemi est caché derrière des couvertures ou retranché dans des positions difficiles à atteindre avec des armes conventionnelles.

Les flammes peuvent contourner certains obstacles, remplir des espaces confinés et forcer l’adversaire à quitter ses positions.

Cette variante est souvent déployée aux côtés d’unités spécialisées dans le CQB (Close Quarter Battle), car elle permet de nettoyer rapidement des structures avant l’entrée des troupes. Dans certaines batailles, les clones utilisent ces AT-RT pour ouvrir des brèches psychologiques autant que physiques dans les lignes séparatistes.

[image:11|AT-RT lance-flammes, vu de profil]

Cependant, cette version possède aussi plusieurs faiblesses :

- portée plus courte que les autres variantes ;
- réserves de carburant limitées ;
- vulnérabilité accrue si l’ennemi cible les réservoirs incendiaires.

Malgré ces risques, l’AT-RT lance-flammes reste une arme de choc redoutable, capable de transformer un environnement entier en zone interdite en quelques instants.

Ces trois variantes montrent la polyvalence exceptionnelle de l’AT-RT. Que ce soit pour la reconnaissance rapide, la suppression intensive ou le nettoyage de positions fortifiées, chaque modèle répond à un besoin tactique précis et renforce l’efficacité des unités clones sur le champ de bataille.

## N°5 Fondamentaux du tire

Les fondamentaux du tir doivent être suivi à la lettre pour éviter tout tir contre un allié ou tout problème

- Une arme doit toujours être considérée comme chargé.
- Ne jamais pointer ou laisser pointer le canon d’une arme sur quelque chose que l’on ne souhaite pas détruire.
- Garder l’index hors de la queue de détente tant que les organes de visée ne sont pas alignés sur l’objectif.
- Être sûr de son objectif et de son environnement.

Dès votre entrée dans la hussard, nous considérons que vous les avez lu et que vous les connaissez.

## N°6 Stade de l’arme

### Stade 0

- l’arme est rangée dans le dos

### Stade 1

- l’arme est sortie
- mode de l’arme en “safe”
- doigt hors de la queu de détante
- arme pointée vers le sol

### Stade 2

- l’arme est sortie
- mode de l’arme “non safe”
- doigt sur la queu de détante
- arme pointée vers ce qu’on veut détruire

## N°7 C.Q.B

Le Close Quarter Battle (CQB), ou combat rapproché, représente l’un des domaines les plus exigeants et les plus dangereux maîtrisés par le Hussard de la 41st. Cette discipline regroupe l’ensemble des techniques de combat menées à très courte distance, généralement dans des environnements confinés ou urbains où les affrontements se jouent en quelques secondes. Contrairement aux combats conventionnels à moyenne ou longue portée, le CQB plonge les opérateurs dans des situations où la visibilité est réduite, les réactions doivent être instantanées et où chaque erreur peut entraîner la perte de toute une équipe.

Les Hussards sont spécifiquement entraînés pour intervenir dans des bâtiments, complexes industriels, bunkers, vaisseaux, couloirs étroits, zones résidentielles ou infrastructures stratégiques. Dans ce type d’environnement, les menaces peuvent surgir de n’importe quelle direction : derrière une porte, dans une cage d’escalier, au coin d’un couloir ou même parmi des civils. L’objectif d’une unité CQB est donc d’éliminer ou de neutraliser une menace avec une violence extrêmement rapide tout en conservant un contrôle total de la situation.

La formation CQB du Hussard de la 41st repose sur plusieurs piliers fondamentaux. Le premier est la vitesse d’exécution. Chaque mouvement est répété des centaines de fois afin de devenir instinctif.

Lors d’un assaut, les opérateurs doivent entrer dans une pièce, identifier les menaces, couvrir leurs angles et sécuriser l’espace en seulement quelques secondes. Cette rapidité ne doit cependant jamais compromettre la précision. Les Hussards sont entraînés à tirer avec une exactitude absolue, même sous stress intense, afin d’éviter les tirs fratricides ou les pertes civiles.

Le second pilier est la coordination d’équipe. En CQB, un opérateur isolé devient extrêmement vulnérable. Les Hussards agissent donc comme un seul organisme, où chaque membre connaît précisément son rôle et sa position. Certains ouvrent les voies d’accès, d’autres assurent la couverture des angles morts tandis que les éléments arrière sécurisent les couloirs et préviennent toute contre-attaque. La communication est souvent réduite au minimum : gestes tactiques, contacts visuels ou simples impulsions radio suffisent à transmettre les ordres afin de préserver l’effet de surprise.

Le troisième pilier est la maîtrise psychologique. Le combat rapproché est brutal, chaotique et extrêmement stressant. Les distances d’engagement sont si faibles que les opérateurs voient directement leurs adversaires au moment de l’affrontement. Les Hussards sont donc conditionnés à garder leur sang-froid dans des situations où l’adrénaline peut provoquer panique ou hésitation. Leur entraînement les expose à des simulations réalistes avec fumigènes, explosions, obscurité, cris et tirs réels afin de renforcer leur résistance mentale et leur capacité de décision sous pression.

Le Hussard de la 41st maîtrise également différentes techniques d’entrée tactique. Selon la situation, une porte peut être ouverte discrètement, détruite par charge explosive ou forcée mécaniquement. Une fois la brèche créée, l’escouade doit pénétrer rapidement dans la zone tout en maintenant une domination immédiate de l’espace. Chaque angle est contrôlé avec précision pour empêcher l’ennemi de réagir. Cette capacité à “prendre une pièce” en quelques instants est au cœur de la doctrine CQB.

L’équipement utilisé par les Hussards dans ce type d’opération est spécialement adapté au combat rapproché. Les armes sont compactes et maniables afin de faciliter les déplacements dans des espaces réduits. Les viseurs holographiques, lampes tactiques et systèmes de communication intégrés permettent une acquisition rapide des cibles et une coordination efficace même dans l’obscurité totale. Les protections balistiques sont allégées pour conserver un maximum de mobilité, car en CQB la vitesse est souvent plus importante qu’un blindage lourd.

Les missions impliquant le CQB sont nombreuses et particulièrement sensibles. Les Hussards peuvent être déployés pour des opérations de libération d’otages, des raids contre des chefs ennemis, la capture d’objectifs stratégiques, le nettoyage de bâtiments occupés ou encore des combats urbains intensifs. Dans certains cas, ils interviennent aussi à bord de vaisseaux ou de structures fermées, où chaque couloir devient un champ de bataille extrêmement dangereux.

Le combat rapproché fait du Hussard de la 41st une unité capable de frapper avec précision au cœur même des positions ennemies. Là où des forces conventionnelles pourraient être ralenties ou subir de lourdes pertes, les Hussards utilisent leur entraînement, leur discipline et leur cohésion pour dominer des environnements complexes et mortels. Leur efficacité en CQB ne repose pas uniquement sur leur puissance de feu, mais surtout sur leur capacité à agir plus vite, plus intelligemment et plus brutalement que leur adversaire.', 'fichiers' => [['hussard-dc15s.webp', 'image/webp'], ['hussard-sb2.webp', 'image/webp'], ['hussard-dc17.webp', 'image/webp'], ['hussard-sonar.webp', 'image/webp'], ['hussard-detonateur.webp', 'image/webp'], ['hussard-tenue.webp', 'image/webp'], ['hussard-atrt-face.webp', 'image/webp'], ['hussard-atrt-profil.webp', 'image/webp'], ['hussard-atrt-z6-face.webp', 'image/webp'], ['hussard-atrt-z6-profil.webp', 'image/webp'], ['hussard-atrt-feu-face.webp', 'image/webp'], ['hussard-atrt-feu-profil.webp', 'image/webp']]],
        ['titre' => 'Spécialité Hussard', 'specialite' => 'Hussard Compagnie', 'corps' => '[image:0|Hussard de la 41st]

Le Hussard de la 41st est une unité d’infanterie légère, elle a pour objectif la reconnaissance avancée, le combat rapproché, l\'entraînement de forces irrégulières et l’appuie aux troupes de premières lignes.

## Le matériel du Hussard

Tout Hussard qui se respecte a une monture, la principale n’est nulle autre que l’ATRT, Standard (Canon monocoup), Lourd (Z6) et Fournaise (Lance-Flamme).

> **SEUL LES HUSSARDS ONT LE DROIT DE PILOTER LES ATRT** (exception faite des ARCS ROGUES).

[image:1|ATRT]

## L’armement du Hussard

L’armement du hussard définit son style de combat,

### DC-15S

[image:2|DC-15S]

### SB-2

[image:3|SB-2]

### Dual DC-17

[image:4|Dual DC-17]

### Détonateurs thermiques

[image:5|Détonateurs thermiques]

### Grenades sonar

[image:6|Grenades sonar]

## Tenue de base

[image:7|Tenue de base]

[image:8|Tenue de base]

## Code de désignation

Le code de désignation matricule du Hussard est **“HUS”**

Exemple : 41st HUS CPL 2685

**VOIR ET SAVOIR POUR LA GLOIRE !**', 'fichiers' => [['spe-hussard-soldat.webp', 'image/webp'], ['spe-hussard-atrt.webp', 'image/webp'], ['spe-hussard-dc15s.webp', 'image/webp'], ['spe-hussard-sb2.webp', 'image/webp'], ['spe-hussard-dc17.webp', 'image/webp'], ['spe-hussard-detonateurs.webp', 'image/webp'], ['spe-hussard-sonar.webp', 'image/webp'], ['spe-hussard-tenue-1.webp', 'image/webp'], ['spe-hussard-tenue-2.webp', 'image/webp'], ['Specialite Hussard - 41st.pdf', 'application/pdf']]],
        ['titre' => 'Dispositions réglementaires', 'specialite' => null, 'corps' => '*Affectations et responsabilités des nouveaux postes. Rédacteur et signataire : Vice-Commandant 58-98, le 13/12/2026 à 20H00.*

## TITRE I — DISPOSITIONS GÉNÉRALES

### Article 1 — Objet et entrée en vigueur

À compter du 18 décembre 2026, une nouvelle hiérarchie interne à la 41st Légion d\'Élite entrera en vigueur.

Cette réforme a pour objectif de renforcer l\'organisation de la légion, de clarifier la répartition des responsabilités et de garantir à chaque membre un rôle défini au sein de la structure.

Le présent document a pour objet de définir les attributions, les droits, les devoirs ainsi que les limites d\'autorité propres à chaque poste de la hiérarchie.

### Article 2 — Organisation hiérarchique

La 41st Légion d\'Élite est organisée autour de trois niveaux hiérarchiques principaux :

- L\'état-major de la légion, chargé de la direction et de la supervision générale de celle-ci.
- Les compagnies, chargées de l\'encadrement et de la gestion des effectifs qui leur sont rattachés.
- Les sections et détachements, chargés de la gestion et du développement de leurs spécialisations respectives.

Chaque membre est tenu de respecter la chaîne de commandement et les directives émanant de ses supérieurs hiérarchiques.

### Article 3 — De l\'autorité hiérarchique

Tout responsable dispose d\'une autorité correspondant aux attributions de son poste.

L\'exercice de cette autorité doit s\'effectuer dans le respect des directives du commandement et des dispositions du règlement intérieur.

En cas de désaccord entre deux responsables placés dans un même domaine de commandement, l\'autorité du supérieur hiérarchique prévaut.

## TITRE II — DE L\'ÉTAT-MAJOR DE LA LÉGION

### Article 4 — Composition de l\'état-major

L\'état-major de la 41st Légion d\'Élite est composé de trois postes :

- Le Commandant de la légion.
- Le Commandant en second.
- L\'Officier exécutif de la légion.

L\'état-major assure la direction générale, la coordination et le suivi de l\'ensemble des structures de la légion.

### Article 5 — Du Commandant de la légion

Le Commandant de la Légion est l\'autorité suprême de la 41st Légion d\'Élite. Il est responsable de son fonctionnement, de son organisation et de son évolution.

À ce titre, il dispose de l\'ensemble des prérogatives nécessaires à l\'administration et à la direction de la légion.

Il est notamment chargé :

- De définir les orientations et les objectifs de la légion.
- De superviser l\'ensemble des compagnies, sections et détachements.
- De décider et de mettre en œuvre les réformes structurelles et organisationnelles.
- De nommer, promouvoir ou relever de leurs fonctions les responsables de la légion.
- De prendre toute décision relative à la gestion des effectifs et au fonctionnement de la légion.
- De veiller au respect du règlement intérieur et des directives du commandement.

En matière de distinctions, il est autorisé à attribuer les médailles de 1ère, 2e et de 3e classes.

Il représente également la 41st Légion d\'Élite auprès des autres structures et instances de la communauté.

### Article 6 — Du Commandant en second

Le Commandant en second a pour mission principale d\'assister le Commandant de la légion dans l\'exercice de ses fonctions.

Il participe à la direction et à la supervision de la légion et peut être chargé, par délégation, de toute mission relevant des prérogatives du commandement.

En matière de distinctions, il est autorisé à attribuer les médailles de 1ère, 2e et de 3e classes.

En cas d\'absence officielle du Commandant de la légion, inscrite au registre des absences, le Commandant en second assume l\'intégralité de ses prérogatives et exerce temporairement l\'autorité suprême sur la légion.

La simple absence ponctuelle du Commandant de la légion, sans inscription au registre des absences, ne constitue pas un transfert d\'autorité.

En cas de désaccord entre le Commandant de la légion et son Commandant en second, la décision du Commandant de la légion prévaut.

### Article 7 — De l\'Officier exécutif de la légion

L\'Officier exécutif de la légion assure la liaison entre l\'état-major et les différentes compagnies.

Il constitue un intermédiaire privilégié pour la transmission des directives du commandement et la remontée des informations relatives au fonctionnement de la légion.

À ce titre, il est chargé :

- De transmettre et de veiller à l\'application des directives émanant de l\'état-major.
- De centraliser les rapports, les comptes rendus et les informations transmis par les différentes compagnies.
- D\'assurer le suivi administratif et organisationnel des compagnies.
- De signaler à l\'état-major toute difficulté ou irrégularité constatée au sein des structures de la légion.

Il dispose également des prérogatives suivantes :

- Il peut promouvoir les membres des sections, sous réserve d\'obtenir l\'accord du responsable de leur compagnie.
- Il peut annoncer les nominations et promotions des chefs de section et des responsables de compagnie, lorsque celles-ci lui sont déléguées par le commandement.
- Il peut sanctionner librement les membres de la légion, dans les limites des droits de sanction accordés à son grade par le règlement intérieur.

L\'Officier exécutif de la légion ne dispose toutefois d\'aucune autorité lui permettant de décider seul de la nomination d\'un membre à un poste de responsabilité. Ces décisions relèvent exclusivement du commandement.

En matière de distinctions, il est autorisé à attribuer les médailles de 1ère, 2e et de 3e classes sans autorisation préalable du commandement.

Cette prérogative ne s\'étend toutefois pas à l\'attribution des 3e et 4e rubans des spécialités Hussard et Scout, dont l\'attribution demeure exclusivement réservée au commandement de la légion.

## TITRE III — DU COMMANDEMENT DES COMPAGNIES

### Article 8 — Composition des compagnies

Chaque compagnie est placée sous la responsabilité de deux officiers :

- L\'Officier de commandement de compagnie.
- L\'Officier exécutif de compagnie.

Les compagnies sont directement subordonnées à l\'état-major de la légion.

Elles assurent l\'encadrement, la gestion et la coordination des sections et détachements qui leur sont rattachés.

### Article 9 — De l\'Officier de commandement de compagnie

L\'Officier de commandement est le responsable principal de sa compagnie. Il assure la gestion de ses effectifs, l\'organisation de ses structures et le bon fonctionnement de l\'ensemble des sections qui lui sont rattachées.

À ce titre, il dispose de l\'autorité nécessaire pour :

- Affecter les membres aux différentes sections de sa compagnie.
- Déterminer les postes et fonctions occupés par les membres, dans les limites de son autorité.
- Organiser et superviser le fonctionnement général de sa compagnie.
- Assurer le suivi des responsables placés sous son commandement.

Il ne peut toutefois procéder seul à la nomination d\'un chef de section ou d\'un Officier exécutif de compagnie. Toute nomination à ces postes doit préalablement recevoir l\'accord d\'au moins un membre de l\'état-major de la 41st.

En matière de spécialisation, il représente l\'autorité de référence de sa compagnie.

Il doit notamment :

- S\'assurer du bon suivi des unités et de leur progression.
- Veiller au respect des formations et des exigences propres à chaque spécialisation.
- S\'assurer que les documents relatifs aux spécialisations sont régulièrement actualisés et conformes aux dernières réformes.
- Contrôler le respect de la hiérarchie interne des sections.
- Faire remonter à l\'état-major les difficultés rencontrées et les besoins de sa compagnie.

Il assure également la liaison entre l\'état-major et les différentes sections de sa compagnie.

En matière de distinctions, il est autorisé à attribuer les médailles de 2e et de 3e classes sans autorisation préalable de l\'état-major.

Cette prérogative ne s\'étend toutefois pas à l\'attribution des 3e et 4e rubans des spécialités Hussard et Scout, dont l\'attribution demeure exclusivement réservée au commandement de la légion.

### Article 10 — De l\'Officier exécutif de compagnie

L\'Officier exécutif de compagnie assiste l\'Officier de commandement dans l\'ensemble de ses fonctions.

Il participe activement à la gestion des effectifs, à la supervision des sections et au suivi de la spécialisation de la compagnie.

Il dispose des mêmes prérogatives et responsabilités que l\'Officier de commandement et peut prendre des décisions de manière autonome, que celui-ci soit présent ou absent.

Toutefois, ses décisions doivent impérativement respecter les directives établies par l\'Officier de commandement.

En cas de désaccord entre les deux officiers, l\'avis et les directives de l\'Officier de commandement prévalent.

En matière de distinctions, il est autorisé à attribuer les médailles de 2e et de 3e classes sans autorisation préalable de l\'état-major.

Cette prérogative ne s\'étend toutefois pas à l\'attribution des 3e et 4e rubans des spécialités Hussard et Scout, dont l\'attribution demeure exclusivement réservée au commandement de la légion.

## TITRE IV — DU COMMANDEMENT DES SECTIONS

### Article 11 — Composition des sections

Les sections sont organisées autour de trois fonctions principales :

- Le Chef de section.
- L\'Adjoint au chef de section.
- Les Soldats.

Chaque section est responsable d\'une spécialisation ou d\'un domaine d\'activité particulier au sein de la légion.

Les membres qui la composent sont placés sous l\'autorité de leur Chef de section et de son Adjoint.

### Article 12 — Du Chef de section

Le Chef de section est le responsable principal de la spécialisation qui lui est confiée. Il assure l\'organisation, la gestion et le développement de sa section.

À ce titre, il est le référent principal des membres placés sous son autorité.

Il est notamment chargé :

- De maintenir à jour les documents relatifs à sa spécialisation.
- De s\'assurer de la bonne formation et de la maîtrise des compétences requises par ses effectifs.
- D\'organiser les formations, les entraînements et les remises à niveau nécessaires.
- De veiller au respect des exigences et des procédures propres à sa spécialisation.
- D\'assurer le suivi et la progression des membres de sa section.
- De signaler à sa hiérarchie les difficultés dépassant son niveau de compétence ou d\'autorité.

Il dispose également d\'une autonomie dans la gestion de ses effectifs.

À ce titre, il est autorisé à déterminer les conditions d\'incorporation au sein de sa section et à organiser des épreuves ou tests de recrutement.

Toutefois, les modalités de ces épreuves, notamment leur barème, leur nature et leurs critères d\'évaluation, doivent être préalablement établies et validées par les officiers de la compagnie, au minimum, avant toute mise en application.

Ces épreuves doivent garantir une évaluation impartiale et équitable de l\'ensemble des membres de la 41st Légion d\'Élite.

En matière de promotion, le Chef de section est autorisé à promouvoir, de sa propre autorité, les membres de sa section du grade de CT-S à celui de CPL-C.

En matière disciplinaire, il peut sanctionner les membres placés sous son commandement, sans autorisation préalable de sa hiérarchie, dans les limites des prérogatives de sanction accordées à son grade par le règlement intérieur.

Il est tenu de faire remonter à sa hiérarchie toute situation dépassant ses compétences ou ses prérogatives.

En matière de distinctions, il est autorisé à attribuer les médailles de 3e classe sans autorisation préalable du commandement.

Cette prérogative ne s\'étend toutefois pas à l\'attribution des 3e et 4e rubans des spécialités Hussard et Scout, dont l\'attribution demeure exclusivement réservée au commandement de la légion.

### Article 13 — De l\'Adjoint au chef de section

L\'Adjoint au chef de section a pour mission principale d\'assister le Chef de section dans l\'ensemble de ses fonctions.

Il participe à l\'organisation quotidienne de la section, au suivi des effectifs et à l\'encadrement des membres.

Il doit notamment :

- Assister le Chef de section dans ses responsabilités.
- Participer au suivi de la formation et de la progression des effectifs.
- Veiller à la bonne application des directives du Chef de section.
- Assurer la continuité du fonctionnement de la section lorsque cela est nécessaire.
- Faire remonter au Chef de section les difficultés rencontrées par les membres.

En matière de promotion, l\'Adjoint est autorisé à promouvoir les membres de sa section du grade de CT-S à celui de CPL-C.

Il ne dispose cependant d\'aucune prérogative lui permettant d\'attribuer des médailles ou des titres.

### Article 14 — Du Soldat

Le Soldat est un membre affecté à une section de la 41st Légion d\'Élite.

Il est placé sous l\'autorité de son Chef de section et de son Adjoint et participe aux activités correspondant à sa spécialisation.

À ce titre, il a pour obligations :

- De connaître et de maîtriser les compétences fondamentales de sa spécialisation.
- De respecter les directives et les procédures propres à sa section.
- De participer aux formations et aux activités nécessaires au maintien de ses compétences.
- De respecter la hiérarchie et les directives de ses supérieurs.
- De préserver l\'image, la réputation et les valeurs de sa section ainsi que celles de la 41st Légion d\'Élite.

Il est tenu de signaler à ses supérieurs toute difficulté rencontrée dans l\'exercice de ses fonctions.

## TITRE V — DES DÉTACHEMENTS PARTICULIERS

### Article 15 — Du rattachement des détachements particuliers

Les détachements des Brigades spéciales (ARC) et de l\'Ordre Jedi constituent des structures particulières de la 41st Légion d\'Élite.

Contrairement aux sections classiques, ces détachements ne sont rattachés à aucune compagnie et dépendent directement de l\'état-major de la légion.

Leurs prérogatives s\'exercent donc à l\'échelle de l\'ensemble de la 41st Légion d\'Élite, sans distinction entre les compagnies.

### Article 16 — Du détachement des Brigades spéciales (ARC)

Le détachement des Brigades spéciales (ARC) représente l\'élite du régiment en matière de compétences, d\'expertise et de spécialisation.

Son appartenance à cette structure ne confère toutefois aucune prérogative supplémentaire en matière de gestion des effectifs. Les membres des ARC ne peuvent intervenir sur les membres des autres sections concernant leurs affectations ou leur organisation interne.

En raison de leur niveau d\'expertise, les ARC disposent néanmoins d\'un droit de regard sur les formations dispensées au sein des différentes sections de la légion.

À ce titre, ils sont autorisés à :

- Examiner les formations et les programmes d\'apprentissage dispensés au sein des sections.
- Formuler des observations concernant leur contenu, leur qualité et leur pertinence.
- Demander la modification ou la révision d\'une formation lorsqu\'ils estiment que celle-ci présente des lacunes ou des incohérences.
- Conseiller les responsables de section sur les exigences techniques et les compétences attendues.

Ce droit de regard leur confère une prérogative consultative et technique, sans leur permettre d\'imposer directement des modifications aux responsables des sections.

En cas de désaccord entre les ARC et une section concernant les formations ou les exigences de spécialisation, l\'état-major de la 41st Légion d\'Élite intervient en qualité d\'arbitre.

Il lui appartient alors d\'examiner les positions des différentes parties et de statuer sur la situation. Il peut, à cette occasion, émettre des directives ou imposer des réformes, en tenant compte ou non des avis formulés par les parties concernées.

### Article 17 — Du détachement de l\'Ordre Jedi

Le détachement de l\'Ordre Jedi constitue une structure particulière de la 41st Légion d\'Élite. Ses membres occupent une place importante dans le fonctionnement, le conseil et l\'évolution de la légion.

Les membres de l\'Ordre Jedi ne disposent d\'aucune prérogative particulière en matière de gestion des effectifs. Leur appartenance au détachement ne leur confère aucun pouvoir de décision concernant l\'organisation des compagnies, l\'affectation des membres ou la gestion des sections.

Toutefois, les grades de Général Jedi et de Commandant Jedi leur confèrent des prérogatives particulières en matière de promotion.

Les deux grades disposent des mêmes prérogatives en la matière et sont autorisés à procéder à des promotions au sein de l\'ensemble de la 41st Légion d\'Élite.

Ces promotions doivent impérativement respecter la hiérarchie des grades et les fonctions définies par l\'organigramme de la légion. Un membre ne peut être promu à un grade supérieur à celui correspondant au poste qu\'il occupe effectivement.

À titre d\'exemple, un membre de l\'Ordre Jedi ne peut promouvoir un Soldat au grade de Sergent tant que ce dernier n\'a pas été préalablement nommé Adjoint au chef de section, au minimum.

Toute dérogation à cette règle relève exclusivement d\'une décision exceptionnelle du commandement de la 41st Légion d\'Élite.

Enfin, les membres de l\'Ordre Jedi constituent des conseillers importants auprès du commandement. Ils peuvent être sollicités afin d\'apporter leur expertise, formuler des recommandations et participer aux réflexions concernant l\'organisation, les orientations et l\'évolution de la légion.

## TITRE VI — DISPOSITIONS COMPLÉMENTAIRES

### Article 18 — Du respect des prérogatives

Chaque membre de la 41st Légion d\'Élite est tenu de respecter les attributions et les prérogatives propres à chaque poste.

Aucun responsable ne peut s\'arroger des pouvoirs ne relevant pas de ses fonctions, ni outrepasser les limites de son autorité.

Toute situation ne pouvant être réglée au niveau hiérarchique concerné doit être portée à la connaissance du supérieur compétent.

### Article 19 — De l\'application du règlement intérieur

Les prérogatives disciplinaires, les droits de sanction et les autres dispositions réglementaires demeurent soumis aux règles établies dans le règlement intérieur de la flotte.

Le présent document vient compléter ce dernier en précisant les responsabilités et les compétences propres à chaque poste de la hiérarchie.

En cas de contradiction entre les dispositions du présent document et celles du règlement intérieur, les dispositions du règlement intérieur prévalent.', 'fichiers' => [['Dispositions reglementaires.pdf', 'application/pdf']]],
    ],
];
