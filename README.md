# 健身房会员管理系统

## 🛠 技术栈

- **Frontend**: Vue 3 + Tailwind CSS + Vite
- **Backend**: Laravel 11 + PHP 8.2
- **Database**: MySQL 8.0

## 📋 项目简介

基于 Laravel 框架开发的健身房会员管理系统，实现了会员档案管理、课程预约、消费记录等核心功能。

### 核心功能模块

✅ **会员档案管理**
- 会员注册、查询、修改、删除（CRUD）
- 会员信息搜索（姓名/手机/邮箱）
- 会员状态管理（正常/停用）
- 账户余额管理

✅ **课程管理**
- 课程创建（课程名、教练、时间、容量、价格）
- 课程列表展示
- 课程详情（显示剩余名额）
- 实时容量检查

✅ **预约管理**
- 会员预约课程（自动检查余额和课程容量）
- 预约记录查询
- 取消预约（自动退款）
- 预约状态管理

✅ **消费记录**
- 会员充值（增加余额）
- 课程消费（自动扣减余额）
- 交易记录查询（按时间、类型筛选）

## 🚀 启动指南

### 前置要求
- Docker Desktop已安装并启动

### 一键启动

```bash
cd gymUserSys

# 启动所有服务
docker compose up --build

# 等待容器启动完成（首次启动需要几分钟）
# 看到 "✅ Application is ready!" 表示启动成功
```

## 🔗 服务地址

启动成功后，访问以下地址：

- **前端界面**: http://localhost:3000
- **后端API**: http://localhost:8000/api
- **数据库**: localhost:3306

### 数据库连接信息
- Host: localhost
- Port: 3306
- Database: gym_system
- Username: root
- Password: root123

## 📊 预置测试数据

系统已预置测试数据：
- 5个测试会员（张三、李四、王五、赵六、孙七）
- 6个测试课程（瑜伽、动感单车、力量训练、普拉提、HIIT、拳击）
- 3条预约记录
- 5条交易记录

## 🏗️ 项目架构

### 后端架构（Laravel MVC）

```
backend/
├── app/
│   ├── Http/
│   │   └── Controllers/Api/    # API控制器
│   │       ├── MemberController.php
│   │       ├── CourseController.php
│   │       ├── BookingController.php
│   │       └── TransactionController.php
│   ├── Models/                 # 数据模型
│   │   ├── Member.php
│   │   ├── Course.php
│   │   ├── Booking.php
│   │   └── Transaction.php
│   └── Services/               # 业务逻辑层
│       ├── MemberService.php
│       ├── CourseService.php
│       └── BookingService.php
├── database/
│   ├── migrations/             # 数据库迁移
│   └── seeders/                # 测试数据种子
└── routes/
    └── api.php                 # API路由定义
```

### 前端架构（Vue 3）

```
frontend/
├── src/
│   ├── views/                  # 页面组件
│   │   ├── Members.vue
│   │   ├── Courses.vue
│   │   ├── Bookings.vue
│   │   └── Transactions.vue
│   ├── api/                    # API封装
│   ├── router/                 # 路由配置
│   └── App.vue                 # 根组件
└── tailwind.config.js          # Tailwind配置
```

## 📡 API接口文档

### 会员管理

- `GET /api/members` - 获取会员列表
- `POST /api/members` - 创建会员
- `GET /api/members/{id}` - 获取会员详情
- `PUT /api/members/{id}` - 更新会员信息
- `DELETE /api/members/{id}` - 删除会员
- `GET /api/members/search/{keyword}` - 搜索会员

### 课程管理

- `GET /api/courses` - 获取课程列表
- `POST /api/courses` - 创建课程
- `GET /api/courses/{id}` - 获取课程详情
- `PUT /api/courses/{id}` - 更新课程
- `DELETE /api/courses/{id}` - 删除课程

### 预约管理

- `GET /api/bookings` - 获取预约列表
- `POST /api/bookings` - 创建预约
- `GET /api/bookings/member/{memberId}` - 获取会员预约记录
- `DELETE /api/bookings/{id}` - 取消预约

### 交易记录

- `GET /api/transactions` - 获取交易记录
- `GET /api/transactions/member/{memberId}` - 获取会员交易记录
- `POST /api/transactions/recharge` - 会员充值

## 💡 技术特点

### 后端特性
- ✅ **MVC分层架构**：Controller-Service-Model清晰分离
- ✅ **RESTful API设计**：遵循REST规范
- ✅ **数据库事务**：预约和充值等操作使用事务保证数据一致性
- ✅ **Eloquent ORM**：使用Laravel ORM避免SQL注入
- ✅ **参数验证**：使用Laravel Validator进行严格的参数校验
- ✅ **错误处理**：统一的JSON响应格式
- ✅ **日志记录**：使用Laravel Log记录关键操作
- ✅ **软删除**：会员删除使用软删除机制

### 前端特性
- ✅ **现代化UI**：使用Tailwind CSS打造美观界面
- ✅ **响应式设计**：完美适配PC和移动端
- ✅ **交互反馈**：Hover效果、加载状态、Toast通知
- ✅ **组件化开发**：Vue 3 Composition API
- ✅ **路由管理**：Vue Router实现SPA
- ✅ **API封装**：Axios统一管理HTTP请求

### Docker特性
- ✅ **完全容器化**：前端、后端、数据库全部Docker化
- ✅ **一键启动**：docker compose up即可运行
- ✅ **多阶段构建**：前端使用多阶段构建减小镜像体积
- ✅ **健康检查**：数据库健康检查确保启动顺序
- ✅ **数据持久化**：MySQL数据使用Docker Volume持久化
- ✅ **网络隔离**：使用Docker Network实现服务间通信

## 📝 数据库设计

### 会员表（members）
| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint | 主键 |
| name | varchar(50) | 会员姓名 |
| phone | varchar(20) | 手机号（唯一） |
| email | varchar(100) | 邮箱（唯一） |
| gender | enum | 性别 |
| balance | decimal(10,2) | 账户余额 |
| status | tinyint | 状态（1=正常，0=停用） |

### 课程表（courses）
| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint | 主键 |
| name | varchar(100) | 课程名称 |
| instructor | varchar(50) | 教练姓名 |
| capacity | int | 课程容量 |
| price | decimal(10,2) | 课程价格 |
| schedule_time | datetime | 课程时间 |
| duration | int | 课程时长（分钟） |

### 预约记录表（bookings）
| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint | 主键 |
| member_id | bigint | 会员ID（外键） |
| course_id | bigint | 课程ID（外键） |
| status | enum | 预约状态 |
| booked_at | timestamp | 预约时间 |

### 交易记录表（transactions）
| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint | 主键 |
| member_id | bigint | 会员ID（外键） |
| type | enum | 类型（recharge/consume） |
| amount | decimal(10,2) | 金额 |
| description | varchar(255) | 备注说明 |

## 🔧 开发说明

### 本地开发

```bash
# 后端开发
cd backend
composer install
php artisan serve

# 前端开发
cd frontend
npm install
npm run dev
```

### 停止服务

```bash
docker compose down
```

### 重新构建

```bash
docker compose up --build --force-recreate
```

### 查看日志

```bash
docker compose logs -f backend
docker compose logs -f frontend
```

## 📜 开发规范

- 遵循 PSR-12 代码规范
- 使用语义化命名
- 所有业务逻辑封装在 Service 层
- 使用数据库事务保证数据一致性
- 前端使用 Composition API
- 统一的错误处理和响应格式



## 📄 许可证

MIT License