#نظام Backend API لإدارة فواتير بقالة النور، تم تطويره باستخدام Laravel وMySQL.

#يوفر النظام إمكانية إنشاء الفواتير وحساب الضرائب تلقائياً، وعرض تفاصيل الفواتير، والبحث عن الفواتير باسم الزبون، وتقسيم النتائج إلى صفحات، مع دعم منع تكرار إنشاء الفاتورة باستخدام Idempotency Key.

#1. التقنيات المستخدمة
Backend: Laravel / PHP

Database: MySQL

API Testing: Postman

Automated Testing: Laravel Feature Tests

Development Environment: XAMPP

#2. مميزات
إنشاء فاتورة جديدة مع قائمة المنتجات.

حساب المجموع الفرعي (Subtotal) داخل السيرفر.

حساب ضريبة القيمة المضافة بنسبة 15%.

حساب الإجمالي النهائي تلقائياً.

استخدام العملة اليمنية YER.

التحقق من صحة البيانات المدخلة.

رفض الكميات غير الصالحة والأسعار المفقودة.

عرض فاتورة محددة باستخدام رقمها.

عرض جميع الفواتير.

البحث عن الفواتير باستخدام اسم الزبون.

تقسيم الفواتير إلى صفحات (Pagination).

منع تكرار إنشاء الفاتورة باستخدام Idempotency-Key.

حفظ الفاتورة وعناصرها ضمن عملية قاعدة بيانات واحدة (Database Transaction).
#3. متطلبات التشغيل
Laravel
MySQL.
Postman لاختبار API.
#API Endpoints
http://127.0.0.1:8000/api
POST

/invoices

إنشاء فاتورة جديدة

GET

/invoices/{id}

عرض فاتورة محددة

GET

/invoices

عرض قائمة الفواتير

أرسل الترويسات التالية مع طلبات JSON:
Accept: application/json
Content-Type: application/json

#4. الحسابات المالية
Subtotal = Sum(qty × price)

Tax Amount = Subtotal × 0.15

Total = Subtotal + Tax Amount
#5 منع تكرار الفواتير (Idempotency)


Idempotency-Key: invoice-test-001

عند إرسال طلب إنشاء فاتورة باستخدام مفتاح جديد، يتم إنشاء الفاتورة وحفظ المفتاح معها.

عند إعادة إرسال طلب باستخدام المفتاح نفسه، يعيد السيرفر الفاتورة الموجودة بدلاً من إنشاء فاتورة جديدة.

الطلب الأول: 201 Created

إعادة الطلب بالمفتاح نفسه: 200 OK

يجب استخدام مفتاح فريد لكل عملية إنشاء فاتورة جديدة، وعدم إعادة استخدام المفتاح لعملية مختلفة.

#6 تشغيل الاختبارات الآلية
php artisan test --testdox
Invoice Api (Tests\Feature\InvoiceApi)
 ✔ It creates invoice and calculates totals
 ✔ It rejects negative quantity
 ✔ It rejects missing price
 ✔ It rejects empty items
 ✔ It ignores client supplied total
 ✔ It shows existing invoice
 ✔ It returns 404 for missing invoice
 ✔ It searches invoices by customer
 ✔ It paginates invoices
 ✔ It prevents duplicate invoices with same key

 #7 هيكل قاعدة البيانات

invoices

يحتوي على بيانات الفاتورة:

id

customer

subtotal

tax_rate

tax_amount

total

currency

idempotency_key

created_at

updated_at

invoice_items

يحتوي على عناصر الفاتورة:

id

invoice_id

name

quantity

price

total

created_at

updated_at

العلاقة بين الجدولين:

Invoice 1 -------- * InvoiceItem

كل فاتورة يمكن أن تحتوي على عدة منتجات، وكل منتج مرتبط بفاتورة واحدة.


ملاحظات
المشروع عبارة عن Backend REST API فقط
Developed with Laravel and MySQL.
امير مامون 