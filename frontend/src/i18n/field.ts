export type FieldLocale = 'fr' | 'ar'

export const fieldLocales: { code: FieldLocale; label: string; short: string }[] = [
  { code: 'fr', label: 'Français', short: 'FR' },
  { code: 'ar', label: 'العربية', short: 'ع' },
]

const dict = {
  fr: {
    appName: 'Travail terrain',
    appSubtitle:
      'Équipe CES ESIAI — tâches du jour, méthode détaillée, preuves photo/fichier depuis le téléphone.',
    email: 'E-mail',
    password: 'Mot de passe',
    startToday: 'Commencer aujourd’hui',
    signingIn: 'Connexion…',
    connected: 'Connecté',
    loginFailed: 'Échec de connexion',
    addToHome: 'Ajoutez à l’écran d’accueil pour un usage type application. Console bureau : /',
    day: 'Jour',
    doneCount: 'terminées',
    noTasks: 'Aucune tâche pour votre rôle aujourd’hui. Demandez au chef de projet de vérifier l’affectation.',
    stillNeeded: 'Encore à faire',
    teamBoard: 'Tableau équipe',
    logout: 'Déconnexion',
    today: 'Aujourd’hui',
    retry: 'Réessayer',
    loadTodayFailed: 'Impossible de charger aujourd’hui',
    objective: 'Objectif',
    method: 'Méthode',
    checklist: 'Liste de contrôle',
    expectedProofs: 'Preuves attendues',
    systemInputs: 'À saisir dans le système GRC',
    uploadProof: 'Envoyer une preuve',
    proofLabel: 'Libellé de la preuve (optionnel)',
    takePhoto: 'Prendre une photo / choisir un fichier',
    proofUploaded: 'Preuve enregistrée dans les preuves',
    uploadFailed: 'Échec de l’envoi',
    completionNotes: 'Notes de clôture',
    notesPlaceholder: 'Ce que vous avez trouvé, interlocuteurs, ce qui manque encore…',
    startTask: 'Démarrer la tâche',
    markDone: 'Marquer terminée',
    completed: 'Terminée',
    cannotComplete: 'Impossible de terminer pour l’instant',
    taskCompleted: 'Tâche terminée',
    taskNotFound: 'Tâche introuvable',
    remainingTitle: 'Encore à faire',
    remainingIntro:
      'Travail ouvert jusqu’au jour {day} (playbook max {max}). Quand vous finissez, renvoyez cette liste — c’est la source de vérité.',
    openTasks: 'Tâches ouvertes',
    dayComplete: 'Jour terminé — le chef de projet peut avancer.',
    systemStillNeeded: 'Saisies système encore nécessaires',
    open: 'ouvertes',
    teamBoardTitle: 'Tableau équipe — Jour {day}',
    teamBoardIntro: 'Vue Chef de projet pour le playbook terrain CES ESIAI.',
    advanceDay: 'Passer au jour suivant',
    finishToAdvance: 'Terminez toutes les tâches du jour pour avancer',
    advanced: 'Jour avancé',
    cannotAdvance: 'Impossible d’avancer le jour',
    viewRemaining: 'Voir le reste / encore à faire',
    min: 'min',
    proofs: 'preuves',
    language: 'Langue',
    stageReport: 'Rapport d’étape',
    stageReports: 'Rapports professionnels',
    generateReport: 'Générer le rapport',
    reportGenerated: 'Rapport d’étape enregistré',
    printReport: 'Imprimer / PDF',
    openReport: 'Ouvrir le rapport',
    reportPreview: 'Aperçu professionnel',
    classification: 'Classification',
    executive: 'Synthèse exécutive',
    recommendations: 'Recommandations',
    disclaimers: 'Avertissements',
    scope: 'Périmètre',
    progressByRole: 'Avancement par rôle',
    systemMetrics: 'Indicateurs système',
    stageTimeline: 'Parcours des étapes',
    proHint: 'Chaque jour produit un rapport consulting confidentiel (FR/AR).',
    roles: {
      project_manager: 'Chef de projet GRC',
      asset_manager: 'Responsable inventaire IT',
      security_auditor: 'Auditeur sécurité',
      risk_manager: 'Responsable des risques',
      compliance_officer: 'Conformité & documentation',
    },
    status: {
      todo: 'à faire',
      in_progress: 'en cours',
      done: 'terminée',
      blocked: 'bloquée',
    },
  },
  ar: {
    appName: 'العمل الميداني',
    appSubtitle:
      'فريق CES ESIAI — مهام اليوم، المنهج التفصيلي، وإثباتات بالصور/الملفات من الهاتف.',
    email: 'البريد الإلكتروني',
    password: 'كلمة المرور',
    startToday: 'ابدأ اليوم',
    signingIn: 'جارٍ تسجيل الدخول…',
    connected: 'تم الاتصال',
    loginFailed: 'فشل تسجيل الدخول',
    addToHome: 'أضف إلى الشاشة الرئيسية لاستخدامه كتطبيق. لوحة المكتب: /',
    day: 'اليوم',
    doneCount: 'مكتملة',
    noTasks: 'لا توجد مهام لدورك اليوم. اطلب من مدير المشروع التحقق من التعيين.',
    stillNeeded: 'ما تبقى',
    teamBoard: 'لوحة الفريق',
    logout: 'خروج',
    today: 'اليوم',
    retry: 'إعادة المحاولة',
    loadTodayFailed: 'تعذر تحميل مهام اليوم',
    objective: 'الهدف',
    method: 'المنهج',
    checklist: 'قائمة التحقق',
    expectedProofs: 'الإثباتات المطلوبة',
    systemInputs: 'ما يجب إدخاله في نظام GRC',
    uploadProof: 'رفع إثبات',
    proofLabel: 'تسمية الإثبات (اختياري)',
    takePhoto: 'التقط صورة / اختر ملفاً',
    proofUploaded: 'تم حفظ الإثبات في الأدلة',
    uploadFailed: 'فشل الرفع',
    completionNotes: 'ملاحظات الإنهاء',
    notesPlaceholder: 'ما وجدتموه، من قابلتم، وما الذي ما زال ناقصاً…',
    startTask: 'بدء المهمة',
    markDone: 'تعليم كمكتملة',
    completed: 'مكتملة',
    cannotComplete: 'لا يمكن الإنهاء الآن',
    taskCompleted: 'اكتملت المهمة',
    taskNotFound: 'المهمة غير موجودة',
    remainingTitle: 'ما تبقى',
    remainingIntro:
      'العمل المفتوح حتى اليوم {day} (أقصى يوم في الدليل {max}). عند الانتهاء أرسلوا هذه القائمة — هي المرجع.',
    openTasks: 'مهام مفتوحة',
    dayComplete: 'اكتمل اليوم — يمكن لمدير المشروع التقدم.',
    systemStillNeeded: 'إدخالات النظام المطلوبة بعد',
    open: 'مفتوحة',
    teamBoardTitle: 'لوحة الفريق — اليوم {day}',
    teamBoardIntro: 'عرض مدير المشروع لدليل العمل الميداني CES ESIAI.',
    advanceDay: 'الانتقال إلى اليوم التالي',
    finishToAdvance: 'أكملوا كل مهام اليوم للتقدم',
    advanced: 'تم التقدم لليوم التالي',
    cannotAdvance: 'تعذر التقدم لليوم التالي',
    viewRemaining: 'عرض المتبقي',
    min: 'د',
    proofs: 'إثباتات',
    language: 'اللغة',
    stageReport: 'تقرير مرحلي',
    stageReports: 'تقارير مهنية',
    generateReport: 'إنشاء التقرير',
    reportGenerated: 'تم حفظ التقرير المرحلي',
    printReport: 'طباعة / PDF',
    openReport: 'فتح التقرير',
    reportPreview: 'معاينة مهنية',
    classification: 'التصنيف',
    executive: 'الملخص التنفيذي',
    recommendations: 'التوصيات',
    disclaimers: 'إخلاء المسؤولية',
    scope: 'النطاق',
    progressByRole: 'التقدم حسب الدور',
    systemMetrics: 'مؤشرات النظام',
    stageTimeline: 'مسار المراحل',
    proHint: 'كل يوم يُنتج تقريراً استشارياً سرياً (فرنسية/عربية).',
    roles: {
      project_manager: 'مدير مشروع الحوكمة والمخاطر والامتثال',
      asset_manager: 'مسؤول جرد تقنية المعلومات',
      security_auditor: 'مدقق الأمن',
      risk_manager: 'مسؤول المخاطر',
      compliance_officer: 'الامتثال والتوثيق',
    },
    status: {
      todo: 'للتنفيذ',
      in_progress: 'قيد التنفيذ',
      done: 'مكتملة',
      blocked: 'موقوفة',
    },
  },
} as const

export type FieldDict = {
  [K in keyof (typeof dict)['fr']]: (typeof dict)['fr'][K] extends string
    ? string
    : { [P in keyof (typeof dict)['fr'][K]]: string }
}

export function getFieldDict(locale: FieldLocale): FieldDict {
  return dict[locale] as FieldDict
}

export function tf(
  locale: FieldLocale,
  key: string,
  vars?: Record<string, string | number>,
): string {
  const parts = key.split('.')
  let cur: unknown = dict[locale]
  for (const p of parts) {
    if (cur && typeof cur === 'object' && p in (cur as object)) {
      cur = (cur as Record<string, unknown>)[p]
    } else {
      cur = undefined
      break
    }
  }
  let text = typeof cur === 'string' ? cur : key
  if (vars) {
    for (const [k, v] of Object.entries(vars)) {
      text = text.replaceAll(`{${k}}`, String(v))
    }
  }
  return text
}
