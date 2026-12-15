# 📄 توثيق واجهات برمجة التطبيقات (API Documentation for Frontend)
## نظام ربط الوصفات بمجموعات الخيارات (Option Combination Recipes & Stock Flow)

---

### 📌 نظرة عامة (Overview)
تم تحديث نظام الـ Recipe والمخزون في النظام ليدعم:
1. **ربط الـ Recipe بكل توليفة خيارات (Option Combination)** للمنتجات التي تحتوي على Variations (مثل: حجم + نوع خبز).
2. **قاعدة التحقق (All-or-Nothing Rule)**: الوصفة للمنتج ليست إجبارية (`optional`). ولكن إذا قام الأدمن بإدخال وصفة لأي مجموعة خيارات، **يجب عليه إدخال الوصفات لجميع التوليفات الممكنة** وإلا يُرفض الطلب مع ذكر المجموعات الناقصة.
3. **فحص المخزون الذكي للكاشير**: عند اختيار منتج مع خياراته في السلة، يتم فحص مخزون المواد الخام والوصفات بناءً على التوليفة المختارة تحديداً.
4. **دورة حياة خصم المخزون (Stock Deduction Flow)**:
   - طلبات **المحلي (Dine-in)**: يتم خصم المخزون **فور إرسال الطلب للمطبخ** (عند إضافة العنصر للسلة في: الكاشير، كابتن الصالة، أو طلب الطاولة QR)، ولا يُخصم مجدداً عند الـ Checkout منعاً للتكرار.
   - طلبات **السفري (Takeaway) والدليفري (Delivery)**: يتم خصم المخزون عند **إتمام الطلب (Checkout)**.

---

## 1️⃣ لوحة تحكم الأدمن (Admin Panel)

### أ. إنشاء / تعديل منتج (Create / Update Product)

- **Endpoints**:
  - `POST /api/admin/products` (إنشاء منتج)
  - `POST /api/admin/products/{id}` مع `_method=PUT` (أو `PUT /api/admin/products/{id}` في حال استخدام JSON بدون رفع صورة جديدة)
- **Headers**:
  ```http
  Authorization: Bearer <ADMIN_TOKEN>
  Accept: application/json
  Content-Type: application/json (أو multipart/form-data في حال رفع صورة)
  ```

---

#### 🔹 سيناريو 1: منتج يحتوي على Variations (مع وصفات للتوليفات)

> [!IMPORTANT]
> **قاعدة التوليفات (Combinations)**:
> إذا كان المنتج يحتوي مثلاً على:
> - الحجم: [صغير، وسط]
> - الخبز: [شامي، فينو]
> 
> التوليفات الناتجة = `2 × 2 = 4` توليفات:
> 1. صغير + شامي
> 2. صغير + فينو
> 3. وسط + شامي
> 4. وسط + فينو
> 
> يجب على الفرونت إرسال حقل `option_recipes` محتوياً على كل التوليفات الـ 4، أو عدم إرسال الحقل نهائياً إذا كان المنتج لا يحتاج وصفات.

##### Request Body (JSON):
```json
{
  "name": {
    "ar": "ساندوتش دجاج",
    "en": "Chicken Sandwich"
  },
  "description": {
    "ar": "ساندوتش دجاج مشوي لذيذ",
    "en": "Delicious grilled chicken sandwich"
  },
  "price": 60.00,
  "image": "products/chicken.jpg",
  "category_id": 1,
  "kitchen_id": 1,
  "variations": [
    {
      "name": { "ar": "الحجم", "en": "Size" },
      "status": true,
      "required": true,
      "options": [
        { "name": { "ar": "صغير", "en": "Small" }, "price": 0, "status": true },
        { "name": { "ar": "وسط", "en": "Medium" }, "price": 15, "status": true }
      ]
    },
    {
      "name": { "ar": "نوع الخبز", "en": "Bread" },
      "status": true,
      "required": true,
      "options": [
        { "name": { "ar": "شامي", "en": "Shami" }, "price": 0, "status": true },
        { "name": { "ar": "فينو", "en": "Fino" }, "price": 0, "status": true }
      ]
    }
  ],
  "option_recipes": [
    {
      "option_ids": [101, 201],
      "recipes": [
        {
          "material_id": 5,
          "count": 1,
          "unit_id": 1
        }
      ]
    },
    {
      "option_ids": [101, 202],
      "recipes": [
        {
          "material_id": 5,
          "count": 1,
          "unit_id": 1
        }
      ]
    },
    {
      "option_ids": [102, 201],
      "recipes": [
        {
          "material_id": 5,
          "count": 2,
          "unit_id": 1
        },
        {
          "product_recipe_id": 2,
          "count": 1,
          "unit_id": 1
        }
      ]
    },
    {
      "option_ids": [102, 202],
      "recipes": [
        {
          "material_id": 5,
          "count": 2,
          "unit_id": 1
        },
        {
          "product_recipe_id": 2,
          "count": 1,
          "unit_id": 1
        }
      ]
    }
  ]
}
```

##### شرح بنية عنصر في `option_recipes`:
| الحقل | النوع | الوصف |
|---|---|---|
| `option_ids` | `array<integer>` | مصفوفة معرّفات الـ Options المشكّلة لهذه التوليفة (معرّف واحد من كل Variation). الترتيب غير مهم حيث يقوم السيرفر بترتيبها تلقائياً. |
| `recipes` | `array<object>` | قائمة المكونات المطلوبة لهذه التوليفة. |
| `recipes[].material_id` | `integer (nullable)` | معرّف المادة الخام (Material ID). إجباري في حال عدم تحديد `product_recipe_id`. |
| `recipes[].product_recipe_id` | `integer (nullable)` | معرّف الوصفة المصنعة مسبقاً (Product Recipe ID). إجباري في حال عدم تحديد `material_id`. |
| `recipes[].count` | `integer` | الكمية المطلوبة من المكون للقطعة الواحدة (أكبر من أو يساوي 1). |
| `recipes[].unit_id` | `integer (nullable)` | معرّف وحدة القياس (Unit ID). |

---

#### 🔹 سيناريو 2: منتج بدون Variations (وصفة عادية مباشرة)
المنتجات التي ليس لها خيارات (مثل: علبة بطاطس، مياه غازية) يتم إرسال مصفوفة `recipes` كالسابق:
```json
{
  "name": { "ar": "بطاطس مقلية", "en": "French Fries" },
  "price": 25.00,
  "image": "products/fries.jpg",
  "recipes": [
    {
      "material_id": 3,
      "count": 1,
      "unit_id": 1
    }
  ]
}
```

---

#### ⚠️ استجابة الخطأ في حال نقص أي توليفة (Validation Error 422):
إذا أرسل الفرونت بعض التوليفات ونسي غيرها، يُرجع السيرفر كود `422 Unprocessable Entity` مع أسماء التوليفات الناقصة:
```json
{
  "message": "يجب تحديد الوصفة لجميع مجموعات الاختيارات. المجموعات الناقصة: شامي + وسط",
  "errors": {
    "option_recipes": [
      "يجب تحديد الوصفة لجميع مجموعات الاختيارات. المجموعات الناقصة: شامي + وسط"
    ]
  }
}
```

---

### ب. استجابة تفاصيل المنتج (Product Response Structure)
سواء عند الـ `GET /api/admin/products/{id}` أو `GET /api/admin/products` مع `include_recipes=true`:
```json
{
  "status": true,
  "data": {
    "id": 10,
    "name": { "ar": "ساندوتش دجاج", "en": "Chicken Sandwich" },
    "price": 60.00,
    "image": "http://example.com/storage/products/chicken.jpg",
    "variations": [ ... ],
    "recipes": [ ... ], // الوصفة العامة للمنتج في حال عدم وجود options
    "option_recipes": [
      {
        "id": 15,
        "option_combination_key": "101,201",
        "option_ids": [101, 201],
        "option_names": {
          "ar": "صغير + شامي",
          "en": "Small + Shami"
        },
        "recipes": [
          {
            "id": 30,
            "product_manufact_id": 15,
            "material_id": 5,
            "material": {
              "id": 5,
              "name": { "ar": "جبنة موزاريلا", "en": "Mozzarella Cheese" }
            },
            "product_recipe_id": null,
            "product_recipe": null,
            "count": 1,
            "unit_id": 1,
            "unit": { "id": 1, "name": { "ar": "جرام", "en": "Gram" }, "value": 1 }
          }
        ]
      }
    ]
  }
}
```

---

## 2️⃣ شاشة الكاشير (Cashier Cart & Checkout)

### أ. إضافة عنصر للسلة (Add to Cart)
- **Endpoint**: `POST /api/cashier/cart`
- **Headers**:
  ```http
  Authorization: Bearer <CASHIER_TOKEN>
  Accept: application/json
  Content-Type: application/json
  ```
- **Body**:
  ```json
  {
    "module": "takeaway", // أو "dinein" أو "delivery"
    "product_id": 10,
    "quantity": 2,
    "table_id": 1, // إجباري إذا كان module = dinein
    "without_recipe": false, // اختياري (لتجاوز فحص المخزون)
    "variations": [
      {
        "variation_id": 1,
        "option_ids": [102] // وسط
      },
      {
        "variation_id": 2,
        "option_ids": [201] // شامي
      }
    ]
  }
  ```

#### 🚨 استجابة نقص المخزون (422 Insufficient Stock):
إذا كان المخزون في هذا الفرع غير كافٍ للمكونات الخاصة بالتوليفة المختارة:
```json
{
  "status": false,
  "message": "المخزون المتوفر للمادة الخام (جبنة موزاريلا) في هذا الفرع غير كافٍ. المتاح: 1.00، المطلوب: 4.00.",
  "insufficient_ingredient": {
    "type": "material", // أو "product_recipe"
    "id": 5,
    "name": "جبنة موزاريلا",
    "available_stock": 1.0,
    "required_quantity": 4.0,
    "can_bypass": true
  }
}
```

#### 💡 كيف يتعامل الفرونت إند مع نقص المخزون؟
1. تظهر رسالة تنبيه للمستخدم تفيد بأن المادة غير متوفرة بالكمية المطلوبة.
2. بما أن `can_bypass === true`، يمكن إظهار زر للمستخدم: **"متابعة الطلب وتجاوز فحص المخزون"**.
3. إذا وافق المستخدم، يُعاد إرسال نفس الطلب مع إضافة:
   `"without_recipe": true`

#### ⚡ سلوك الخصم للـ Dine-in:
إذا كان `module: "dinein"`، يتم خصم المكونات من مخزون الفرع **في نفس لحظة إضافة العنصر بنجاح (201)** وإرساله لطابعة/شاشة المطبخ.

---

### ب. إتمام الدفع والطلب (Checkout)
- **Endpoint**: `POST /api/cashier/orders/checkout`
- **Headers**:
  ```http
  Authorization: Bearer <CASHIER_TOKEN>
  Accept: application/json
  Content-Type: application/json
  ```
- **Body**:
  ```json
  {
    "module": "takeaway",
    "financial_account_id": 1,
    "payment_method_id": 1,
    "paid": true
  }
  ```
- **سلوك المخزون**:
  - إذا كان الطلب `takeaway` أو `delivery`: يتم سحب المكونات من المخزون الآن.
  - إذا كان الطلب `dinein`: **لا يتم خصم المخزون مرة أخرى** (لأنه تم خصمه بالفعل عند الإضافة للمطبخ).

---

## 3️⃣ تطبيقات كابتن الصالة وطلب الطاولة (Captain & Table Order)

### أ. كابتن الصالة (Captain App)
- **Endpoint**: `POST /api/captain/cart`
- **Headers**: `Authorization: Bearer <CAPTAIN_TOKEN>`
- **Body**:
  ```json
  {
    "table_id": 1, // أو "table_code": "T101"
    "product_id": 10,
    "quantity": 2,
    "variations": [
      {
        "variation_id": 1,
        "option_ids": [102]
      }
    ]
  }
  ```
- **سلوك المخزون**: عند إضافة الصنف بنجاح وإرساله للمطبخ، يتم سحب مكونات الوصفة الخاصة بالتوليفة المختارة تلقائياً من مخزون فرع الطاولة.

---

### ب. طلب الطاولة عبر الباركود (Table QR Order)
- **Endpoint**: `POST /api/table-order/cart`
- **Headers**: `Accept: application/json`
- **Body**:
  ```json
  {
    "table_code": "T101",
    "product_id": 10,
    "quantity": 1,
    "lat": 30.0444,
    "lng": 31.2357,
    "variations": [ ... ]
  }
  ```
- **سلوك المخزون**: بمجرد اعتماد العميل للطلب وإرساله للمطبخ، يتم سحب مكونات الوصفة المناسبة للخيارات تلقائياً من مخزون الفرع.

---

## 🛠️ ملخص للمطورين (Quick Cheat-Sheet for Frontend Devs)

| العملية | Endpoint | المعامل الجديد / المتأثر | الملاحظات |
|---|---|---|---|
| حفظ منتج بخيارات | `POST /api/admin/products` | `option_recipes` | إما تغطية جميع توليفات الخيارات أو عدم إرسال الحقل نهائياً. |
| فحص السلة | `POST /api/cashier/cart` | `insufficient_ingredient` | يتم الفحص بحسب توليفة الـ options المختارة، مع إمكانية التمرير بـ `without_recipe: true`. |
| سحب مخزون المحلي (Dinein) | `POST /api/*/cart` | تلقائي | يتم السحب لحظة الإضافة للسلة (إرسال للمطبخ). |
| إتمام الطلب (Checkout) | `POST /api/cashier/orders/checkout` | تلقائي | لا يخصم مجدداً لطلبات المحلي، ويخصم للسفري والدليفري. |
