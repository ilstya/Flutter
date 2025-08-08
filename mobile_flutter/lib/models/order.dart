class Order {
  final int id;
  final String modelType;
  final String clothingType;
  final String materialSource;
  final String scheduleDate;
  final String? designFile;
  final String? notes;
  final String status;
  final Payment? payment;

  Order({
    required this.id,
    required this.modelType,
    required this.clothingType,
    required this.materialSource,
    required this.scheduleDate,
    required this.status,
    this.designFile,
    this.notes,
    this.payment,
  });

  factory Order.fromJson(Map<String, dynamic> json) => Order(
        id: json['id'],
        modelType: json['model_type'],
        clothingType: json['clothing_type'],
        materialSource: json['material_source'],
        scheduleDate: json['schedule_date'],
        designFile: json['design_file'],
        notes: json['notes'],
        status: json['status'],
        payment: json['payment'] != null
            ? Payment.fromJson(json['payment'])
            : null,
      );

  Map<String, dynamic> toJson() => {
        'id': id,
        'model_type': modelType,
        'clothing_type': clothingType,
        'material_source': materialSource,
        'schedule_date': scheduleDate,
        'status': status,
        'design_file': designFile,
        'notes': notes,
      };
}

class Payment {
  final bool isVerified;
  final int? price;
  final String? proofFile;
  final String? paymentMethod;
  final String? invoiceNotes;
  final String? verifiedAt;
  final String? createdAt;

  Payment({
    required this.isVerified,
    this.price,
    this.proofFile,
    this.paymentMethod,
    this.invoiceNotes,
    this.verifiedAt,
    this.createdAt,
  });

  factory Payment.fromJson(Map<String, dynamic> json) => Payment(
        isVerified: json['is_verified'] ?? false,
        price: json['price'],
        proofFile: json['proof_file'],
        paymentMethod: json['payment_method'],
        invoiceNotes: json['invoice_notes'],
        verifiedAt: json['verified_at'],
        createdAt: json['payment_created_at'],
      );

  Map<String, dynamic> toJson() => {
        'is_verified': isVerified,
        'price': price,
        'proof_file': proofFile,
        'payment_method': paymentMethod,
        'invoice_notes': invoiceNotes,
        'verified_at': verifiedAt,
        'payment_created_at': createdAt,
      };
}
