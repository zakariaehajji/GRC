<?php

namespace App\Support;

class FieldPlaybookI18n
{
    public static function roleLabel(string $role, string $lang = 'fr'): string
    {
        $labels = [
            'project_manager' => ['fr' => 'Chef de projet GRC', 'ar' => 'مدير مشروع الحوكمة والمخاطر والامتثال'],
            'asset_manager' => ['fr' => 'Responsable inventaire IT', 'ar' => 'مسؤول جرد تقنية المعلومات'],
            'security_auditor' => ['fr' => 'Auditeur sécurité', 'ar' => 'مدقق الأمن'],
            'risk_manager' => ['fr' => 'Responsable des risques', 'ar' => 'مسؤول المخاطر'],
            'compliance_officer' => ['fr' => 'Conformité & documentation', 'ar' => 'الامتثال والتوثيق'],
        ];

        return $labels[$role][$lang] ?? ($labels[$role]['fr'] ?? $role);
    }

    public static function localize(array $task, string $lang = 'fr'): array
    {
        $code = $task['code'] ?? '';
        $pack = self::all()[$code][$lang] ?? self::all()[$code]['fr'] ?? null;
        if (! $pack) {
            return $task;
        }

        foreach (['title', 'objective', 'method', 'checklist', 'expected_proofs', 'system_inputs'] as $key) {
            if (array_key_exists($key, $pack)) {
                $task[$key] = $pack[$key];
            }
        }

        if (isset($task['field_role'])) {
            $task['role_label'] = self::roleLabel((string) $task['field_role'], $lang);
        }

        return $task;
    }

    public static function all(): array
    {
        return [
            'D1-PM-KICKOFF' => [
                'fr' => [
                    'title' => 'Réunion de lancement avec la direction ESIAI',
                    'objective' => 'Aligner le sponsor, le périmètre et les règles de communication.',
                    'method' => "1) Rencontrer le DG / Direction + responsable IT.\n2) Confirmer la mission : baseline cybersécurité (pas de claim de certification).\n3) Confirmer le périmètre : scolarité, LMS, e-mail, wifi, labs, site, admissions.\n4) Confirmer les exclusions (ex. pas de pentest sauf contrat).\n5) Capturer le PV et les décisions.\n6) Saisir les parties prenantes dans l’engagement.",
                    'checklist' => ['Sponsor nommé et joignable', 'Périmètre et exclusions rédigés', 'Cadence hebdo validée', 'Parties prenantes saisies'],
                    'expected_proofs' => ['Photo de présence ou PV signé', 'Note de confirmation du périmètre'],
                    'system_inputs' => ['Parties prenantes', 'Notes de périmètre / exclusions'],
                ],
                'ar' => [
                    'title' => 'اجتماع الانطلاق مع إدارة ESIAI',
                    'objective' => 'مواءمة الراعي والنطاق وقواعد التواصل.',
                    'method' => "1) لقاء المدير العام/الإدارة + مسؤول تقنية المعلومات.\n2) تأكيد المهمة: خط أساس للأمن السيبراني (دون ادعاء شهادة).\n3) تأكيد النطاق: التسجيل، LMS، البريد، الواي فاي، المختبرات، الموقع، القبول.\n4) تأكيد الاستثناءات (مثلاً لا اختبار اختراق إلا بعقد).\n5) توثيق المحضر والقرارات.\n6) إدخال أصحاب المصلحة في نظام المهمة.",
                    'checklist' => ['تم تسمية الراعي وإمكانية الاتصال به', 'كتابة النطاق والاستثناءات', 'اعتماد وتيرة أسبوعية', 'تسجيل أصحاب المصلحة'],
                    'expected_proofs' => ['صورة حضور أو محضر موقّع', 'مذكرة تأكيد النطاق'],
                    'system_inputs' => ['أصحاب المصلحة', 'ملاحظات النطاق/الاستثناءات'],
                ],
            ],
            'D1-ASSET-CAMPUS' => [
                'fr' => [
                    'title' => 'Visite campus & début d’inventaire des emplacements',
                    'objective' => 'Démarrer la cartographie physique / IT d’ESIAI Oujda.',
                    'method' => "1) Parcourir les bâtiments avec un accompagnateur IT.\n2) Lister salles serveurs / baies réseau.\n3) Photographier les baies (sans mots de passe).\n4) Noter zones wifi et salles de labs.\n5) Créer Locations + premiers Assets dans l’app.",
                    'checklist' => ['Salle serveurs/réseau identifiée', 'Au moins 10 actifs ébauchés', 'Propriétaires nommés si connus'],
                    'expected_proofs' => ['Photos salles/baies (sans secrets)', 'Brouillon d’inventaire'],
                    'system_inputs' => ['Emplacements', 'Actifs initiaux'],
                ],
                'ar' => [
                    'title' => 'جولة الحرم وبداية جرد المواقع',
                    'objective' => 'بدء خريطة المواقع المادية وتقنية المعلومات لـ ESIAI وجدة.',
                    'method' => "1) جولة المباني مع مرافق تقنية المعلومات.\n2) حصر غرف الخوادم/خزائن الشبكة.\n3) تصوير الخزائن (بدون كلمات مرور).\n4) تسجيل مناطق الواي فاي والمختبرات.\n5) إنشاء المواقع وأول الأصول في التطبيق.",
                    'checklist' => ['تحديد غرفة الخوادم/الشبكة', 'مسودة 10 أصول على الأقل', 'تسمية المالكين إن وُجدوا'],
                    'expected_proofs' => ['صور الغرف/الخزائن (بدون أسرار)', 'مسودة الجرد'],
                    'system_inputs' => ['المواقع', 'الأصول الأولية'],
                ],
            ],
            'D1-AUD-BASELINE' => [
                'fr' => [
                    'title' => 'Entretien baseline des contrôles de sécurité',
                    'objective' => 'Comprendre accès, sauvegardes et incidents actuels.',
                    'method' => "1) Interviewer l’admin IT avec notes structurées.\n2) Qui crée les comptes ? mots de passe partagés ? MFA ?\n3) Fréquence sauvegarde, dernier test de restauration, copie offline.\n4) Dernier incident de sécurité.\n5) Collecter les politiques existantes comme preuves.",
                    'checklist' => ['Processus d’accès décrit', 'Processus de sauvegarde décrit', 'Contact incident nommé'],
                    'expected_proofs' => ['Notes d’entretien', 'Fichier de politique existante'],
                    'system_inputs' => ['Entretien', 'Preuves'],
                ],
                'ar' => [
                    'title' => 'مقابلة خط الأساس لضوابط الأمن',
                    'objective' => 'فهم إدارة الوصول والنسخ الاحتياطي والحوادث الحالية.',
                    'method' => "1) مقابلة مسؤول تقنية المعلومات بملاحظات منظمة.\n2) من ينشئ الحسابات؟ كلمات مرور مشتركة؟ MFA؟\n3) تكرار النسخ، آخر اختبار استعادة، نسخة غير متصلة.\n4) آخر حادث أمني.\n5) جمع أي سياسات موجودة كأدلة.",
                    'checklist' => ['وصف عملية الوصول', 'وصف عملية النسخ الاحتياطي', 'تسمية جهة اتصال الحوادث'],
                    'expected_proofs' => ['ملاحظات المقابلة', 'ملف سياسة إن وُجد'],
                    'system_inputs' => ['سجل مقابلة', 'أدلة'],
                ],
            ],
            'D1-RISK-CONTEXT' => [
                'fr' => [
                    'title' => 'Contexte risques & services critiques',
                    'objective' => 'Lister les services métier qui doivent rester disponibles.',
                    'method' => "1) Services critiques : admissions, scolarité, LMS, e-mail, examens, paiements.\n2) Pour chacun : propriétaire, impact d’indisponibilité.\n3) Rédiger 5 risques candidats (scores plus tard si besoin).\n4) Noter dépendances fournisseurs.",
                    'checklist' => ['Liste services critiques prête', '≥5 risques candidats', 'Dépendances fournisseurs notées'],
                    'expected_proofs' => ['Photo/tableau services critiques', 'Notes de risques'],
                    'system_inputs' => ['Processus discovery', 'Brouillon risques'],
                ],
                'ar' => [
                    'title' => 'سياق المخاطر والخدمات الحرجة',
                    'objective' => 'حصر الخدمات التي يجب أن تبقى متاحة لـ ESIAI.',
                    'method' => "1) الخدمات الحرجة: القبول، التسجيل، LMS، البريد، الامتحانات، المدفوعات.\n2) لكل خدمة: المالك وأثر التوقف.\n3) صياغة 5 مخاطر مرشحة.\n4) تسجيل اعتمادات الموردين.",
                    'checklist' => ['قائمة الخدمات الحرجة جاهزة', '5 مخاطر مرشحة على الأقل', 'تسجيل اعتمادات الموردين'],
                    'expected_proofs' => ['صورة/لوحة الخدمات الحرجة', 'مسودة المخاطر'],
                    'system_inputs' => ['عمليات الاكتشاف', 'مسودة المخاطر'],
                ],
            ],
            'D1-COMP-LEGAL' => [
                'fr' => [
                    'title' => 'Baseline légale & documentation (MA + école)',
                    'objective' => 'Identifier attentes privacy/sécurité et documents manquants.',
                    'method' => "1) Noter thèmes Loi 09-08 pour données étudiants/staff (carte démo — pas un avis juridique).\n2) Catégories de données personnelles.\n3) Inventaire des politiques existantes (ou aucune).\n4) Suivi documentation (existe / manque).\n5) Ne jamais présenter le texte démo ISO comme officiel.",
                    'checklist' => ['Catégories de données listées', 'Inventaire politiques démarré', 'Disclaimer démo compris'],
                    'expected_proofs' => ['Fiche catégories de données', 'Inventaire politiques'],
                    'system_inputs' => ['Politiques (brouillons si besoin)', 'Notes discovery'],
                ],
                'ar' => [
                    'title' => 'الأساس القانوني والتوثيق (المغرب + المدرسة)',
                    'objective' => 'تحديد متطلبات الخصوصية/الأمن والوثائق الناقصة.',
                    'method' => "1) تسجيل محاور القانون 09-08 لبيانات الطلبة/الموظفين (خريطة تجريبية — ليست استشارة قانونية).\n2) فئات البيانات الشخصية.\n3) جرد السياسات الموجودة أو غيابها.\n4) متتبع الوثائق (موجود/ناقص).\n5) لا تعرضوا نص ISO التجريبي كأنه رسمي.",
                    'checklist' => ['حصر فئات البيانات', 'بدء جرد السياسات', 'فهم تنويه المحتوى التجريبي'],
                    'expected_proofs' => ['ورقة فئات البيانات', 'جرد السياسات'],
                    'system_inputs' => ['السياسات', 'ملاحظات الاكتشاف'],
                ],
            ],
            'D2-PM-STATUS' => [
                'fr' => [
                    'title' => 'Stand-up jour 2 et levée des blocages',
                    'objective' => 'Débloquer l’équipe et vérifier la qualité des preuves.',
                    'method' => "1) Stand-up 15 min avec les 4 membres.\n2) Vérifier les preuves jour 1.\n3) Escalader accès / escort IT manquant.\n4) Mettre à jour les jalons.",
                    'checklist' => ['Stand-up tenu', 'Preuves J1 revues', 'Blocages consignés'],
                    'expected_proofs' => ['Notes de stand-up'],
                    'system_inputs' => ['Jalons', 'Revue avancement terrain'],
                ],
                'ar' => [
                    'title' => 'اجتماع يومي لليوم 2 ورفع العوائق',
                    'objective' => 'إزالة العوائق والتحقق من جودة الإثباتات.',
                    'method' => "1) اجتماع 15 دقيقة مع الأعضاء الأربعة.\n2) مراجعة إثباتات اليوم 1.\n3) تصعيد نقص الوصول/المرافق.\n4) تحديث المعالم.",
                    'checklist' => ['عُقد الاجتماع', 'مراجعة إثباتات اليوم 1', 'تسجيل العوائق'],
                    'expected_proofs' => ['ملاحظات الاجتماع'],
                    'system_inputs' => ['المعالم', 'مراجعة التقدم'],
                ],
            ],
            'D2-ASSET-NETWORK' => [
                'fr' => [
                    'title' => 'Inventaire réseau & applications',
                    'objective' => 'Documenter switches/AP/pare-feu et applications/bases clés.',
                    'method' => "1) Inventaire équipement réseau (marque/modèle/IP si dispo).\n2) Lister apps : annuaire, scolarité, LMS, CMS, e-mail, backups.\n3) Identifier bases et hébergement.\n4) Assigner owner_name.\n5) Saisir dans Assets.",
                    'checklist' => ['Équipements réseau saisis', 'Liste apps saisie', 'Owners sur actifs critiques'],
                    'expected_proofs' => ['Photos baies réseau', 'Export/liste apps'],
                    'system_inputs' => ['Actifs (réseau + apps)'],
                ],
                'ar' => [
                    'title' => 'جرد الشبكة والتطبيقات',
                    'objective' => 'توثيق المبدلات/نقاط الوصول/الجدار الناري والتطبيقات وقواعد البيانات.',
                    'method' => "1) جرد أجهزة الشبكة.\n2) حصر التطبيقات: الدليل، التسجيل، LMS، الموقع، البريد، النسخ.\n3) تحديد قواعد البيانات ومكان الاستضافة.\n4) تعيين المالك.\n5) الإدخال في وحدة الأصول.",
                    'checklist' => ['إدخال أجهزة الشبكة', 'إدخال قائمة التطبيقات', 'تعيين ملاك الأصول الحرجة'],
                    'expected_proofs' => ['صور خزائن الشبكة', 'قائمة التطبيقات'],
                    'system_inputs' => ['الأصول (شبكة + تطبيقات)'],
                ],
            ],
            'D2-AUD-ACCESS' => [
                'fr' => [
                    'title' => 'Revue gestion des accès & comptes privilégiés',
                    'objective' => 'Évaluer création, partage et révocation des comptes.',
                    'method' => "1) Échantillonner comptes admin (noms seulement).\n2) Processus départ étudiants/staff.\n3) Comptes génériques / partagés.\n4) Captures politique mot de passe si UI.\n5) Noter observations pour findings.",
                    'checklist' => ['Échantillon admin revu', 'Joiner/leaver noté', 'Preuves jointes'],
                    'expected_proofs' => ['Notes processus accès', 'Captures UI/politique'],
                    'system_inputs' => ['Preuves', 'Notes entretien'],
                ],
                'ar' => [
                    'title' => 'مراجعة إدارة الوصول والحسابات المميزة',
                    'objective' => 'تقييم إنشاء الحسابات ومشاركتها وإلغائها.',
                    'method' => "1) عينة من حسابات المشرفين (أسماء فقط).\n2) مسار مغادرة الطلبة/الموظفين.\n3) الحسابات المشتركة/العامة.\n4) لقطات سياسة كلمة المرور إن وُجدت.\n5) تسجيل ملاحظات للنتائج لاحقاً.",
                    'checklist' => ['مراجعة عينة المشرفين', 'توثيق مسار الانضمام/المغادرة', 'إرفاق أدلة'],
                    'expected_proofs' => ['ملاحظات عملية الوصول', 'لقطات واجهة/سياسة'],
                    'system_inputs' => ['الأدلة', 'ملاحظات المقابلة'],
                ],
            ],
            'D2-RISK-SCORE' => [
                'fr' => [
                    'title' => 'Noter les premiers risques (probabilité × impact)',
                    'objective' => 'Créer le registre des risques avec scoring 5×5.',
                    'method' => "1) Convertir candidats J1 en risques.\n2) Scorer avec IT + sponsor.\n3) Focus : ransomware, fuite PII étudiants, intégrité examens, e-mail, panne fournisseur.\n4) Stratégie de traitement initiale.",
                    'checklist' => ['≥5 risques saisis', 'Scores renseignés', 'Owners proposés'],
                    'expected_proofs' => ['Notes atelier scoring'],
                    'system_inputs' => ['Risques avec scores'],
                ],
                'ar' => [
                    'title' => 'تقييم أول المخاطر (الاحتمال × الأثر)',
                    'objective' => 'إنشاء سجل المخاطر بتقييم 5×5.',
                    'method' => "1) تحويل مرشحي اليوم 1 إلى مخاطر.\n2) التقييم مع تقنية المعلومات والراعي.\n3) التركيز: الفدية، تسريب بيانات الطلبة، سلامة الامتحانات، البريد، تعطل مورد.\n4) اقتراح معالجة أولية.",
                    'checklist' => ['إدخال 5 مخاطر على الأقل', 'تعيين الدرجات', 'اقتراح الملاك'],
                    'expected_proofs' => ['ملاحظات ورشة التقييم'],
                    'system_inputs' => ['المخاطر مع الدرجات'],
                ],
            ],
            'D2-COMP-POLICIES' => [
                'fr' => [
                    'title' => 'Rédiger le socle minimum de politiques sécurité',
                    'objective' => 'Préparer les brouillons de politiques nécessaires à l’école.',
                    'method' => "Rédiger (1–2 pages) :\n- Usage acceptable\n- Contrôle d’accès\n- Sauvegarde\n- Contacts réponse incident\nStatut=draft. Pas de claim ISO.",
                    'checklist' => ['Usage acceptable', 'Accès', 'Sauvegarde', 'Contacts incident'],
                    'expected_proofs' => ['Fichiers brouillons politiques'],
                    'system_inputs' => ['Entrées module Politiques'],
                ],
                'ar' => [
                    'title' => 'صياغة الحد الأدنى من سياسات الأمن',
                    'objective' => 'إعداد مسودات السياسات اللازمة لعمل المدرسة.',
                    'method' => "صياغة صفحات قصيرة:\n- الاستخدام المقبول\n- التحكم بالوصول\n- النسخ الاحتياطي\n- جهات اتصال الاستجابة للحوادث\nالحالة=مسودة. بلا ادعاء ISO.",
                    'checklist' => ['مسودة الاستخدام المقبول', 'مسودة الوصول', 'مسودة النسخ', 'جهات اتصال الحوادث'],
                    'expected_proofs' => ['ملفات مسودات السياسات'],
                    'system_inputs' => ['وحدة السياسات'],
                ],
            ],
            'D3-PM-EVIDENCE-QA' => [
                'fr' => [
                    'title' => 'Contrôle qualité des preuves',
                    'objective' => 'S’assurer que les preuves sont utilisables pour le rapport.',
                    'method' => "1) Revoir flou / fuite de secrets.\n2) Demander re-upload si credentials visibles.\n3) Vérifier lien preuve↔tâche.\n4) Mini point client.",
                    'checklist' => ['QA preuves fait', 'Update client envoyé'],
                    'expected_proofs' => ['Photo checklist QA'],
                    'system_inputs' => ['Statuts revue preuves'],
                ],
                'ar' => [
                    'title' => 'مراقبة جودة الإثباتات',
                    'objective' => 'ضمان صلاحية الإثباتات للتقرير النهائي.',
                    'method' => "1) مراجعة الضبابية/تسريب الأسرار.\n2) طلب إعادة رفع إن ظهرت بيانات الدخول.\n3) التحقق من ربط الإثبات بالمهمة.\n4) تحديث مختصر للعميل.",
                    'checklist' => ['إتمام مراجعة الجودة', 'إرسال تحديث للعميل'],
                    'expected_proofs' => ['صورة قائمة مراجعة الجودة'],
                    'system_inputs' => ['حالات مراجعة الأدلة'],
                ],
            ],
            'D3-ASSET-LABS' => [
                'fr' => [
                    'title' => 'Inventaire labs / BYOD / postes étudiants',
                    'objective' => 'Capturer l’exposition labs cybersécurité et BYOD.',
                    'method' => "1) Inventaire PCs labs et imaging centralisé ?\n2) Ségrégation wifi BYOD.\n3) Outils labs dual-use.\n4) Criticité enseignement vs admin.",
                    'checklist' => ['Labs inventoriés', 'Notes BYOD', 'Criticité définie'],
                    'expected_proofs' => ['Photos labs', 'Notes réseau'],
                    'system_inputs' => ['Actifs labs', 'Notes discovery'],
                ],
                'ar' => [
                    'title' => 'جرد المختبرات / BYOD / أجهزة الطلبة',
                    'objective' => 'رصد تعرض مختبرات الأمن وBYOD.',
                    'method' => "1) جرد حواسيب المختبرات وهل التصوير مركزي.\n2) فصل واي فاي BYOD.\n3) أدوات مختبر قد تكون مزدوجة الاستخدام.\n4) حرجية شبكة التدريس مقابل الإدارة.",
                    'checklist' => ['جرد المختبرات', 'ملاحظات BYOD', 'تعيين الحرجية'],
                    'expected_proofs' => ['صور المختبرات', 'ملاحظات الشبكة'],
                    'system_inputs' => ['أصول المختبرات', 'ملاحظات الاكتشاف'],
                ],
            ],
            'D3-AUD-BACKUP' => [
                'fr' => [
                    'title' => 'Vérification sauvegarde & restauration',
                    'objective' => 'Prouver que les backups existent et que la restauration est testée.',
                    'method' => "1) Observer console / historique jobs.\n2) Date dernier restore test.\n3) Copie offline/offsite.\n4) Screenshots (masquer secrets).\n5) Noter écarts pour findings.",
                    'checklist' => ['Jobs observés', 'Restore test consigné', 'Preuves jointes'],
                    'expected_proofs' => ['Captures jobs backup', 'Note restore test'],
                    'system_inputs' => ['Preuves', 'Notes findings'],
                ],
                'ar' => [
                    'title' => 'التحقق من النسخ الاحتياطي والاستعادة',
                    'objective' => 'إثبات وجود النسخ واختبار الاستعادة.',
                    'method' => "1) مراقبة لوحة النسخ/سجل المهام.\n2) تاريخ آخر اختبار استعادة.\n3) نسخة غير متصلة/خارج الموقع.\n4) لقطات (إخفاء الأسرار).\n5) تسجيل الفجوات للنتائج.",
                    'checklist' => ['ملاحظة مهام النسخ', 'تسجيل اختبار الاستعادة', 'إرفاق أدلة'],
                    'expected_proofs' => ['لقطات مهام النسخ', 'مذكرة اختبار الاستعادة'],
                    'system_inputs' => ['الأدلة', 'ملاحظات النتائج'],
                ],
            ],
            'D3-RISK-TREAT' => [
                'fr' => [
                    'title' => 'Propositions de traitement des risques',
                    'objective' => 'Attacher des traitements aux risques prioritaires.',
                    'method' => "1) Trier par score inhérent.\n2) Top 5 : traitement + cible résiduelle.\n3) Quick wins (MFA, backup offline, durcissement admin).\n4) Aligner avec l’auditeur.",
                    'checklist' => ['Top 5 traitements', 'Quick wins listés'],
                    'expected_proofs' => ['Notes atelier traitements'],
                    'system_inputs' => ['Traitements de risques'],
                ],
                'ar' => [
                    'title' => 'اقتراحات معالجة المخاطر',
                    'objective' => 'ربط معالجات بالمخاطر ذات الأولوية.',
                    'method' => "1) ترتيب حسب الدرجة الكامنة.\n2) أعلى 5: معالجة + هدف متبقٍ.\n3) مكاسب سريعة (MFA، نسخ غير متصل، تحصين المشرفين).\n4) المواءمة مع المدقق.",
                    'checklist' => ['صياغة معالجات أعلى 5', 'حصر المكاسب السريعة'],
                    'expected_proofs' => ['ملاحظات ورشة المعالجة'],
                    'system_inputs' => ['معالجات المخاطر'],
                ],
            ],
            'D3-COMP-ISOMAP' => [
                'fr' => [
                    'title' => 'Cartographie ISO 27001 (contrôles démo)',
                    'objective' => 'Initialiser les évaluations démo avec prudence.',
                    'method' => "1) Choisir la carte [DEMO — NOT OFFICIAL].\n2) Initialiser.\n3) Marquer clairement comme placeholders.\n4) Noter pratiques ESIAI par domaine.\n5) Ne jamais dire au client que c’est le texte ISO officiel.",
                    'checklist' => ['Framework démo initialisé', 'Notes d’applicabilité', 'Disclaimer enregistré'],
                    'expected_proofs' => ['Capture bannière/disclaimer démo'],
                    'system_inputs' => ['Évaluations conformité'],
                ],
                'ar' => [
                    'title' => 'مواءمة ISO 27001 (ضوابط تجريبية)',
                    'objective' => 'تهيئة تقييمات تجريبية بحذر.',
                    'method' => "1) اختيار خريطة [DEMO — NOT OFFICIAL].\n2) التهيئة.\n3) التوضيح أنها عناصر تجريبية.\n4) ملاحظة ممارسات ESIAI لكل مجال.\n5) لا تخبروا العميل أنها نصوص ISO رسمية.",
                    'checklist' => ['تهيئة الإطار التجريبي', 'بدء ملاحظات القابلية للتطبيق', 'تسجيل التنويه'],
                    'expected_proofs' => ['لقطة لافتة/تنويه تجريبي'],
                    'system_inputs' => ['تقييمات الامتثال'],
                ],
            ],
            'D4-PM-FINDINGS-SYNC' => [
                'fr' => [
                    'title' => 'Atelier de triage des findings',
                    'objective' => 'Transformer les observations en findings suivis avec owners.',
                    'method' => "1) Collecter observations auditeur + risques.\n2) Créer Findings (sévérité, preuve).\n3) Assigner Actions + échéances.\n4) Clarifier hors périmètre.",
                    'checklist' => ['Findings créés', 'Actions assignées', 'Client informé du draft'],
                    'expected_proofs' => ['Notes d’atelier'],
                    'system_inputs' => ['Findings', 'Actions'],
                ],
                'ar' => [
                    'title' => 'ورشة فرز النتائج',
                    'objective' => 'تحويل الملاحظات إلى نتائج متتبعة مع ملاك.',
                    'method' => "1) جمع ملاحظات المدقق والمخاطر.\n2) إنشاء النتائج (الشدة، الدليل).\n3) تعيين الإجراءات والمواعيد.\n4) توضيح ما خارج النطاق.",
                    'checklist' => ['إنشاء النتائج', 'تعيين الإجراءات', 'إعلام العميل بالمسودة'],
                    'expected_proofs' => ['ملاحظات الورشة'],
                    'system_inputs' => ['النتائج', 'الإجراءات'],
                ],
            ],
            'D4-ASSET-OWNERS' => [
                'fr' => [
                    'title' => 'Confirmation owners & gel de criticité',
                    'objective' => 'Combler les trous de propriété et classification.',
                    'method' => "1) Actifs sans owner_name.\n2) Confirmer avec IT/départements.\n3) Geler criticité pour snapshot rapport.\n4) Lister inconnus.",
                    'checklist' => ['Owners critiques remplis', 'Liste inconnus documentée'],
                    'expected_proofs' => ['Notes confirmation owners'],
                    'system_inputs' => ['MàJ actifs'],
                ],
                'ar' => [
                    'title' => 'تأكيد ملاك الأصول وتثبيت الحرجية',
                    'objective' => 'سد فجوات الملكية والتصنيف.',
                    'method' => "1) مراجعة الأصول بلا مالك.\n2) التأكيد مع تقنية المعلومات/الأقسام.\n3) تثبيت الحرجية للقطة التقرير.\n4) توثيق المجهول.",
                    'checklist' => ['تعبئة ملاك الأصول الحرجة', 'توثيق قائمة المجهول'],
                    'expected_proofs' => ['ملاحظات تأكيد الملاك'],
                    'system_inputs' => ['تحديثات الأصول'],
                ],
            ],
            'D4-AUD-CONTROLS' => [
                'fr' => [
                    'title' => 'Évaluation des contrôles & pack de preuves',
                    'objective' => 'Enregistrer le statut d’implémentation des thèmes clés.',
                    'method' => "1) Accès, backup, logs, malware, réseau : statut.\n2) Lier preuves dans notes.\n3) not_assessed si pas de preuve.\n4) Synthèse pour le PM.",
                    'checklist' => ['Thèmes clés évalués', 'Preuves référencées', 'Synthèse PM prête'],
                    'expected_proofs' => ['Synthèse auditeur'],
                    'system_inputs' => ['MàJ conformité', 'Preuves'],
                ],
                'ar' => [
                    'title' => 'تقييم الضوابط وحزمة الأدلة',
                    'objective' => 'تسجيل حالة تنفيذ المحاور الرئيسية.',
                    'method' => "1) الوصول، النسخ، السجلات، البرمجيات الخبيثة، الشبكة: الحالة.\n2) ربط الأدلة في الملاحظات.\n3) not_assessed إن لم يوجد دليل.\n4) ملخص لمدير المشروع.",
                    'checklist' => ['تقييم المحاور الرئيسية', 'الإشارة إلى الأدلة', 'جاهزية ملخص مدير المشروع'],
                    'expected_proofs' => ['ملخص المدقق'],
                    'system_inputs' => ['تحديثات الامتثال', 'الأدلة'],
                ],
            ],
            'D4-RISK-REGISTER' => [
                'fr' => [
                    'title' => 'Finaliser le registre des risques v1',
                    'objective' => 'Produire un registre cohérent pour revue direction.',
                    'method' => "1) Références uniques.\n2) Scores résiduels si traitement connu.\n3) acceptance_status pending.\n4) Points heatmap.",
                    'checklist' => ['Registre nettoyé', 'Heatmap revue', 'Acceptations en attente listées'],
                    'expected_proofs' => ['Export/capture registre'],
                    'system_inputs' => ['Finalisation risques'],
                ],
                'ar' => [
                    'title' => 'إنهاء سجل المخاطر الإصدار 1',
                    'objective' => 'إنتاج سجل متسق لمراجعة الإدارة.',
                    'method' => "1) مراجع فريدة.\n2) درجات متبقية إن عُرفت المعالجة.\n3) حالة القبول معلّقة.\n4) نقاط خريطة الحرارة.",
                    'checklist' => ['تنظيف السجل', 'مراجعة خريطة الحرارة', 'حصر القبولات المعلّقة'],
                    'expected_proofs' => ['تصدير/لقطة السجل'],
                    'system_inputs' => ['إنهاء المخاطر'],
                ],
            ],
            'D4-COMP-DOCS' => [
                'fr' => [
                    'title' => 'Classeur documentation projet',
                    'objective' => 'Organiser tous les documents du package engagement.',
                    'method' => "1) Index : kickoff, inventaires, politiques, preuves, risques, findings.\n2) Noms de fichiers clairs.\n3) Lister manquants pour « encore à faire ».",
                    'checklist' => ['Index créé', 'Liste manquants créée'],
                    'expected_proofs' => ['Fichier index documentation'],
                    'system_inputs' => ['Organisation documents/preuves'],
                ],
                'ar' => [
                    'title' => 'مجلد توثيق المشروع',
                    'objective' => 'تنظيم كل وثائق حزمة المهمة.',
                    'method' => "1) فهرس: الانطلاق، الجرد، السياسات، الأدلة، المخاطر، النتائج.\n2) أسماء ملفات واضحة.\n3) سرد الناقص لقائمة «ما تبقى».",
                    'checklist' => ['إنشاء الفهرس', 'إنشاء قائمة الناقص'],
                    'expected_proofs' => ['ملف فهرس التوثيق'],
                    'system_inputs' => ['تنظيم الوثائق/الأدلة'],
                ],
            ],
            'D5-PM-MGMT-REVIEW' => [
                'fr' => [
                    'title' => 'Répétition revue de direction',
                    'objective' => 'Préparer la revue sponsor findings + risques.',
                    'method' => "1) Agenda : périmètre, top risques, findings, quick wins, suite.\n2) Pas de sur-claim (pas de fausse certification).\n3) Questions ouvertes pour ESIAI.",
                    'checklist' => ['Agenda prêt', 'Top 5 risques/findings sélectionnés'],
                    'expected_proofs' => ['Agenda PDF/photo'],
                    'system_inputs' => ['Démarrage brouillon rapport'],
                ],
                'ar' => [
                    'title' => 'تمرين مراجعة الإدارة',
                    'objective' => 'تحضير مراجعة الراعي للنتائج والمخاطر.',
                    'method' => "1) جدول الأعمال: النطاق، أعلى المخاطر، النتائج، المكاسب السريعة، الخطوات التالية.\n2) بلا مبالغة (بلا شهادة وهمية).\n3) أسئلة مفتوحة لـ ESIAI.",
                    'checklist' => ['جدول الأعمال جاهز', 'اختيار أعلى 5 مخاطر/نتائج'],
                    'expected_proofs' => ['جدول أعمال PDF/صورة'],
                    'system_inputs' => ['بدء مسودة التقرير'],
                ],
            ],
            'D5-ASSET-GAP' => [
                'fr' => [
                    'title' => 'Clôture des écarts d’inventaire',
                    'objective' => 'Fermer les trous restants ou documenter les inconnus.',
                    'method' => "1) Comparer visite vs système.\n2) Ajouter manquants.\n3) Marquer inconnus explicitement.",
                    'checklist' => ['Écarts clos ou documentés', 'Compte final noté'],
                    'expected_proofs' => ['Capture inventaire final'],
                    'system_inputs' => ['Passe finale actifs'],
                ],
                'ar' => [
                    'title' => 'إغلاق فجوات الجرد',
                    'objective' => 'إغلاق الفجوات المتبقية أو توثيق المجهول.',
                    'method' => "1) مقارنة الجولة مع النظام.\n2) إضافة الناقص.\n3) تعليم المجهول صراحة.",
                    'checklist' => ['إغلاق/توثيق الفجوات', 'تسجيل العدد النهائي'],
                    'expected_proofs' => ['لقطة الجرد النهائي'],
                    'system_inputs' => ['تمريرة أصول نهائية'],
                ],
            ],
            'D5-AUD-FINAL' => [
                'fr' => [
                    'title' => 'Validation auditeur des actions correctives',
                    'objective' => 'S’assurer que les actions sont précises et fondées sur preuves.',
                    'method' => "1) Revue wording SMART.\n2) Rejeter le vague.\n3) Type de preuve de clôture.\n4) pending_validation si besoin.",
                    'checklist' => ['Actions revues', 'Attentes preuves définies'],
                    'expected_proofs' => ['Notes revue actions'],
                    'system_inputs' => ['MàJ actions'],
                ],
                'ar' => [
                    'title' => 'تحقق المدقق من الإجراءات التصحيحية',
                    'objective' => 'ضمان أن الإجراءات محددة ومستندة إلى أدلة.',
                    'method' => "1) مراجعة صياغة SMART.\n2) رفض الغامض.\n3) نوع دليل الإغلاق.\n4) pending_validation عند الحاجة.",
                    'checklist' => ['مراجعة الإجراءات', 'تحديد توقعات الأدلة'],
                    'expected_proofs' => ['ملاحظات مراجعة الإجراءات'],
                    'system_inputs' => ['تحديثات الإجراءات'],
                ],
            ],
            'D5-RISK-ACCEPT' => [
                'fr' => [
                    'title' => 'Candidats d’acceptation de risque pour le sponsor',
                    'objective' => 'Préparer les risques résiduels à accepter formellement.',
                    'method' => "1) Risques non corrigeables ce mois.\n2) Rationnels d’acceptation.\n3) Ne pas marquer accepté sans sponsor.\n4) Apporter la liste au PM.",
                    'checklist' => ['Candidats listés', 'Rationnels rédigés'],
                    'expected_proofs' => ['Fiche candidats acceptation'],
                    'system_inputs' => ['Brouillons acceptation risques'],
                ],
                'ar' => [
                    'title' => 'مرشحو قبول المخاطر للراعي',
                    'objective' => 'تحضير المخاطر المتبقية التي تحتاج قبولاً رسمياً.',
                    'method' => "1) مخاطر لا يمكن إصلاحها هذا الشهر.\n2) صياغة مبررات القبول.\n3) لا تُعلَّم مقبولة بلا راعٍ.\n4) إحضار القائمة لمدير المشروع.",
                    'checklist' => ['حصر المرشحين', 'صياغة المبررات'],
                    'expected_proofs' => ['ورقة مرشحي القبول'],
                    'system_inputs' => ['مسودات قبول المخاطر'],
                ],
            ],
            'D5-COMP-REPORT' => [
                'fr' => [
                    'title' => 'Assembler le récit du rapport draft',
                    'objective' => 'Rédiger le narratif exécutif + disclaimer méthodologique.',
                    'method' => "1) Générer snapshot rapport.\n2) Disclaimer : métriques ≠ certification.\n3) Caution framework démo.\n4) Annexes (actifs, risques, findings).",
                    'checklist' => ['Draft généré', 'Disclaimers inclus'],
                    'expected_proofs' => ['Fichier rapport draft'],
                    'system_inputs' => ['Rapports'],
                ],
                'ar' => [
                    'title' => 'تجميع سرد مسودة التقرير',
                    'objective' => 'كتابة السرد التنفيذي وتنويه المنهج.',
                    'method' => "1) توليد لقطة التقرير.\n2) تنويه: المقاييس ≠ شهادة.\n3) تحذير الإطار التجريبي.\n4) ملاحق (أصول، مخاطر، نتائج).",
                    'checklist' => ['توليد المسودة', 'إدراج التنويهات'],
                    'expected_proofs' => ['ملف مسودة التقرير'],
                    'system_inputs' => ['التقارير'],
                ],
            ],
            'D6-PM-CLIENT' => [
                'fr' => [
                    'title' => 'Session de validation client',
                    'objective' => 'Parcourir les résultats draft avec ESIAI et collecter le feedback.',
                    'method' => "1) Présenter sans blâmer.\n2) Confirmer les faits avec IT.\n3) Capturer points contestés.\n4) Owners internes école.",
                    'checklist' => ['Session tenue', 'Feedback capturé', 'Owners confirmés'],
                    'expected_proofs' => ['PV de réunion'],
                    'system_inputs' => ['MàJ findings', 'Owners actions'],
                ],
                'ar' => [
                    'title' => 'جلسة تحقق مع العميل',
                    'objective' => 'استعراض نتائج المسودة مع ESIAI وجمع الملاحظات.',
                    'method' => "1) العرض بلا لوم.\n2) تأكيد الوقائع مع تقنية المعلومات.\n3) تسجيل النقاط المتنازع عليها.\n4) ملاك داخليون في المدرسة.",
                    'checklist' => ['عقد الجلسة', 'تسجيل الملاحظات', 'تأكيد الملاك'],
                    'expected_proofs' => ['محضر الاجتماع'],
                    'system_inputs' => ['تحديث النتائج', 'ملاك الإجراءات'],
                ],
            ],
            'D6-ASSET-HANDOFF' => [
                'fr' => [
                    'title' => 'Remise du registre d’actifs à l’IT',
                    'objective' => 'Rendre l’inventaire maintenable par l’IT ESIAI.',
                    'method' => "1) Partager la liste.\n2) Expliquer màj owners.\n3) Nommer le mainteneur post-mission.",
                    'checklist' => ['Remise faite', 'Mainteneur nommé'],
                    'expected_proofs' => ['Accusé de remise'],
                    'system_inputs' => ['Notes actifs'],
                ],
                'ar' => [
                    'title' => 'تسليم سجل الأصول لتقنية المعلومات',
                    'objective' => 'جعل الجرد قابلاً للصيانة من تقنية معلومات ESIAI.',
                    'method' => "1) مشاركة القائمة.\n2) شرح تحديث الملاك.\n3) تسمية المسؤول بعد المهمة.",
                    'checklist' => ['إتمام التسليم', 'تسمية المسؤول'],
                    'expected_proofs' => ['إقرار التسليم'],
                    'system_inputs' => ['ملاحظات الأصول'],
                ],
            ],
            'D6-AUD-CLOSE' => [
                'fr' => [
                    'title' => 'Gel du pack de preuves',
                    'objective' => 'Geler l’ensemble de preuves utilisé pour le rapport.',
                    'method' => "1) Marquer preuves revues.\n2) Lister preuves faibles.\n3) Confirmer hashes fichiers clés.",
                    'checklist' => ['Liste gel preuves', 'Preuves faibles notées'],
                    'expected_proofs' => ['Index preuves'],
                    'system_inputs' => ['Statuts revue preuves'],
                ],
                'ar' => [
                    'title' => 'تجميد حزمة الأدلة',
                    'objective' => 'تجميد مجموعة الأدلة المستخدمة للتقرير.',
                    'method' => "1) تعليم الأدلة المراجعة.\n2) سرد الأدلة الضعيفة.\n3) تأكيد هاشات الملفات الرئيسية.",
                    'checklist' => ['قائمة تجميد الأدلة', 'تسجيل الأدلة الضعيفة'],
                    'expected_proofs' => ['فهرس الأدلة'],
                    'system_inputs' => ['حالات مراجعة الأدلة'],
                ],
            ],
            'D6-RISK-ROADMAP' => [
                'fr' => [
                    'title' => 'Feuille de route traitements 90 jours',
                    'objective' => 'Donner à ESIAI un plan de remédiation séquencé.',
                    'method' => "1) Grouper 30/60/90 jours.\n2) Effort S/M/L.\n3) Réalisme budget école privée.",
                    'checklist' => ['Roadmap 30/60/90 rédigée'],
                    'expected_proofs' => ['Fiche roadmap'],
                    'system_inputs' => ['Échéances actions', 'Traitements'],
                ],
                'ar' => [
                    'title' => 'خارطة طريق المعالجة لـ 90 يوماً',
                    'objective' => 'منح ESIAI خطة معالجة متسلسلة.',
                    'method' => "1) تجميع 30/60/90 يوماً.\n2) تقدير الجهد S/M/L.\n3) واقعية ميزانية مدرسة خاصة.",
                    'checklist' => ['صياغة خارطة 30/60/90'],
                    'expected_proofs' => ['ورقة خارطة الطريق'],
                    'system_inputs' => ['مواعيد الإجراءات', 'المعالجات'],
                ],
            ],
            'D6-COMP-FINALDOCS' => [
                'fr' => [
                    'title' => 'Pack politiques pour revue client',
                    'objective' => 'Livrer les brouillons pour workflow d’approbation ESIAI.',
                    'method' => "1) Packager drafts.\n2) Autorité d’approbation (DG).\n3) review_date suggérées.\n4) status=draft jusqu’à signature.",
                    'checklist' => ['Pack prêt', 'Circuit d’approbation défini'],
                    'expected_proofs' => ['Pack politiques PDF/zip'],
                    'system_inputs' => ['Politiques'],
                ],
                'ar' => [
                    'title' => 'حزمة السياسات لمراجعة العميل',
                    'objective' => 'تسليم المسودات لمسار اعتماد ESIAI.',
                    'method' => "1) تجميع المسودات.\n2) جهة الاعتماد (المدير العام).\n3) اقتراح تواريخ مراجعة.\n4) الحالة=مسودة حتى التوقيع.",
                    'checklist' => ['الحزمة جاهزة', 'تحديد مسار الاعتماد'],
                    'expected_proofs' => ['حزمة سياسات PDF/zip'],
                    'system_inputs' => ['السياسات'],
                ],
            ],
            'D7-PM-CLOSE' => [
                'fr' => [
                    'title' => 'Clôture engagement & backlog restant',
                    'objective' => 'Clôturer le cycle et lister ce qu’il reste à ajouter au système.',
                    'method' => "1) Lancer le board « Encore à faire ».\n2) Lister tâches ouvertes + saisies manquantes.\n3) Approuver rapport si prêt.\n4) Avancer/terminer playbook.\n5) Envoyer le reste à l’équipe plateforme.",
                    'checklist' => ['Liste restante exportée', 'Statut rapport décidé', 'Débrief équipe'],
                    'expected_proofs' => ['Checklist clôture', 'Export encore à faire'],
                    'system_inputs' => ['Approbation rapport', 'Avance/clôture field'],
                ],
                'ar' => [
                    'title' => 'إغلاق المهمة والمتبقي',
                    'objective' => 'إغلاق الدورة وسرد ما يجب إضافته للنظام بعد.',
                    'method' => "1) فتح لوحة «ما تبقى».\n2) سرد المهام المفتوحة والإدخالات الناقصة.\n3) اعتماد التقرير إن جاهز.\n4) تقدم/إنهاء الدليل.\n5) إرسال المتبقي لفريق المنصة.",
                    'checklist' => ['تصدير قائمة المتبقي', 'تقرير الحالة', 'جلسة ختامية للفريق'],
                    'expected_proofs' => ['قائمة إغلاق', 'تصدير ما تبقى'],
                    'system_inputs' => ['اعتماد التقرير', 'تقدم/إغلاق الميدان'],
                ],
            ],
            'D7-ASSET-ARCHIVE' => [
                'fr' => [
                    'title' => 'Snapshot final des actifs',
                    'objective' => 'Capturer les comptes pour l’annexe rapport.',
                    'method' => "1) Compter par catégorie/criticité.\n2) Screenshot résumé.\n3) Noter exclusions.",
                    'checklist' => ['Comptes capturés', 'Exclusions notées'],
                    'expected_proofs' => ['Capture résumé actifs'],
                    'system_inputs' => ['Comptes analytics/actifs'],
                ],
                'ar' => [
                    'title' => 'لقطة نهائية للأصول',
                    'objective' => 'التقاط الأعداد لملحق التقرير.',
                    'method' => "1) العد حسب الفئة/الحرجية.\n2) لقطة الملخص.\n3) تسجيل الاستثناءات.",
                    'checklist' => ['التقاط الأعداد', 'تسجيل الاستثناءات'],
                    'expected_proofs' => ['لقطة ملخص الأصول'],
                    'system_inputs' => ['أعداد التحليلات/الأصول'],
                ],
            ],
            'D7-AUD-LESSONS' => [
                'fr' => [
                    'title' => 'Retours d’expérience auditeur',
                    'objective' => 'Consiger ce qui a marché et les contrôles à revoir chaque trimestre.',
                    'method' => "1) Créer/màj Audit de l’engagement.\n2) Faiblesses récurrentes.\n3) Prochaine fenêtre d’audit.",
                    'checklist' => ['Audit màj', 'Lessons listées'],
                    'expected_proofs' => ['Note lessons learned'],
                    'system_inputs' => ['Audits'],
                ],
                'ar' => [
                    'title' => 'دروس مستفادة للمدقق',
                    'objective' => 'تسجيل ما نجح وما يجب إعادة فحصه فصلياً.',
                    'method' => "1) إنشاء/تحديث سجل التدقيق.\n2) نقاط الضعف المتكررة.\n3) اقتراح نافذة التدقيق التالية.",
                    'checklist' => ['تحديث سجل التدقيق', 'سرد الدروس'],
                    'expected_proofs' => ['مذكرة الدروس المستفادة'],
                    'system_inputs' => ['التدقيقات'],
                ],
            ],
            'D7-RISK-HANDOFF' => [
                'fr' => [
                    'title' => 'Remise du registre des risques',
                    'objective' => 'Permettre à l’école de maintenir le registre après départ.',
                    'method' => "1) Nommer le process owner ESIAI.\n2) Expliquer brièvement le scoring.\n3) Revue trimestrielle suggérée.",
                    'checklist' => ['Owner nommé', 'Cadence revue proposée'],
                    'expected_proofs' => ['Note de remise'],
                    'system_inputs' => ['Notes risques'],
                ],
                'ar' => [
                    'title' => 'تسليم سجل المخاطر',
                    'objective' => 'تمكين المدرسة من صيانة السجل بعد المغادرة.',
                    'method' => "1) تسمية مالك العملية في ESIAI.\n2) شرح موجز للتقييم.\n3) اقتراح مراجعة فصلية.",
                    'checklist' => ['تسمية المالك', 'اقتراح وتيرة المراجعة'],
                    'expected_proofs' => ['مذكرة التسليم'],
                    'system_inputs' => ['ملاحظات المخاطر'],
                ],
            ],
            'D7-COMP-ARCHIVE' => [
                'fr' => [
                    'title' => 'Archive conformité & suivis légaux restants',
                    'objective' => 'Archiver et lister les suivis légaux/compliance encore nécessaires.',
                    'method' => "1) Archiver le set final.\n2) Reste : DPA vendors, conservation, sensibilisation.\n3) Alimenter le backlog PM.",
                    'checklist' => ['Archive faite', 'Liste de suivi prête'],
                    'expected_proofs' => ['Index archive', 'Liste de suivi'],
                    'system_inputs' => ['Politiques', 'Liste besoins système restants'],
                ],
                'ar' => [
                    'title' => 'أرشفة الامتثال والمتابعات القانونية المتبقية',
                    'objective' => 'الأرشفة وسرد المتابعات القانونية/الامتثال المتبقية.',
                    'method' => "1) أرشفة المجموعة النهائية.\n2) المتبقي: اتفاقيات معالجة مع الموردين، الاحتفاظ، التوعية.\n3) تغذية قائمة مدير المشروع.",
                    'checklist' => ['إتمام الأرشفة', 'جاهزية قائمة المتابعة'],
                    'expected_proofs' => ['فهرس الأرشيف', 'قائمة المتابعة'],
                    'system_inputs' => ['السياسات', 'قائمة احتياجات النظام المتبقية'],
                ],
            ],
        ];
    }
}
