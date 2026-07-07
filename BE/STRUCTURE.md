# Backend (BE) Structure

## Removed Features
The following features have been completely removed from the system:
- ❌ **Branch Management** - No longer needed
- ❌ **Transfer Stock** - Removed along with related tables
- ❌ **Flow Type** - Not required anymore  
- ❌ **Money Flows** - Removed from the system

### Deleted Files
- ✅ All branch-related migrations
- ✅ All transfer_stock-related migrations
- ✅ All flow_type-related migrations
- ✅ All money_flows-related migrations
- ✅ FlowTypeSeeder.php

### Cleaned Code
- ✅ Removed all `id_branch` references from controllers
- ✅ Removed all `.branch` relationship loads
- ✅ Updated validation rules in UnitController
- ✅ Simplified user queries and responses
- ✅ Removed branch filtering logic

## Current Structure

```
BE/
├── app/
│   ├── Console/Commands/
│   ├── Http/
│   │   ├── Controllers/          # API Controllers
│   │   │   ├── AuthController.php
│   │   │   ├── UserController.php
│   │   │   ├── ProductController.php
│   │   │   ├── ProductTypeController.php
│   │   │   ├── UnitController.php
│   │   │   ├── PurchaseOrderController.php
│   │   │   ├── PurchaseOrderDetailController.php
│   │   │   ├── SalesOrderController.php
│   │   │   ├── SalesOrderDetailController.php
│   │   │   ├── CustomerController.php
│   │   │   ├── DeliveryController.php
│   │   │   ├── RequestController.php
│   │   │   └── Controller.php
│   │   └── Middleware/
│   ├── Models/                   # Database Models
│   │   ├── User.php
│   │   ├── Role.php
│   │   ├── Product.php
│   │   ├── ProductType.php
│   │   ├── Unit.php
│   │   ├── PurchaseOrder.php
│   │   ├── PurchaseOrderDetail.php
│   │   ├── SalesOrder.php
│   │   ├── SalesOrderDetail.php
│   │   ├── Customer.php
│   │   ├── Delivery.php
│   │   └── RequestModel.php
│   ├── Services/
│   │   └── PredictionService.php
│   └── Providers/
│
├── bootstrap/
├── config/                       # Configuration Files
│   ├── app.php
│   ├── auth.php
│   ├── database.php
│   ├── prediction.php
│   └── ...
│
├── database/
│   ├── migrations/              # Database Migrations (cleaned)
│   ├── factories/
│   ├── seeders/                 # Database Seeders (cleaned)
│   │   ├── DatabaseSeeder.php
│   │   ├── RoleSeeder.php
│   │   └── ✅ FlowTypeSeeder.php (DELETED)
│   │
│
├── routes/
│   ├── api.php                  # API Routes (cleaned)
│   ├── web.php
│   └── console.php
│
├── storage/
├── tests/
│
├── public/
│   └── index.php
│
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
│
├── vendor/                      # Composer dependencies
├── .env                         # Environment file
├── composer.json
├── package.json
├── artisan
└── phpunit.xml
```

## Key Models

### User
- id
- name
- email
- username
- password
- id_role (FK to Role)

### Product Management
- **Product**: Product master data
- **ProductType**: Product variants/types
- **Unit**: Stock units (no branch field)

### Purchase Orders
- **PurchaseOrder**: Purchase order headers
- **PurchaseOrderDetail**: Purchase order line items

### Sales Orders
- **SalesOrder**: Sales order headers  
- **SalesOrderDetail**: Sales order line items

### Other Entities
- **Customer**: Customer data
- **Delivery**: Delivery records
- **Role**: User roles
- **RequestModel**: Request/inquiry model

## Clean API Routes

All routes filtered by authenticated user (no branch filtering):
- `/product` - Products management
- `/product-types` - Product types management
- `/unit` - Inventory units
- `/purchase-order` - Purchase orders
- `/sales-order` - Sales orders
- `/customer` - Customers management
- `/delivery` - Deliveries management
- `/auth` - Authentication (register, login, logout)
- `/user` - User management

## Removed Endpoints
- ❌ Branch-related endpoints
- ❌ Transfer stock endpoints
- ❌ Money flow endpoints
- ❌ Flow type endpoints

## Next Steps

1. **Frontend (FE) Cleanup**: Follow same cleanup process for FE components
2. **Database Migration**: Run fresh migrations without removed tables
3. **Testing**: Verify all endpoints work correctly
4. **Documentation**: Update API documentation to reflect new structure

---
Last Updated: May 2026
