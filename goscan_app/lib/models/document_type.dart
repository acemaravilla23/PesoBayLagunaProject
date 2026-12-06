class DocumentType {
  final String id;
  final String name;
  final String description;
  final String icon;
  final List<String> requiredFields;

  const DocumentType({
    required this.id,
    required this.name,
    required this.description,
    required this.icon,
    required this.requiredFields,
  });

  static const List<DocumentType> availableTypes = [
    DocumentType(
      id: '1st_sem_regform',
      name: '1st Semester Registration Form',
      description: 'Scan this document',
      icon: '📄',
      requiredFields: [],
    ),
    DocumentType(
      id: '2nd_sem_regform',
      name: '2nd Semester Registration Form',
      description: 'Scan this document',
      icon: '📄',
      requiredFields: [],
    ),
    DocumentType(
      id: '1st_sem_cog',
      name: '1st Semester Copy of Grade',
      description: 'Scan this document',
      icon: '🎓',
      requiredFields: [],
    ),
    DocumentType(
      id: 'brgy_indigency',
      name: 'Barangay Indigency',
      description: 'Scan this document',
      icon: '🏛️',
      requiredFields: [],
    ),
  ];

  static DocumentType? getById(String id) {
    try {
      return availableTypes.firstWhere((type) => type.id == id);
    } catch (e) {
      return null;
    }
  }
}
