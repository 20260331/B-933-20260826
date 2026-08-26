# API 接口文档

## 基本信息

- **Base URL**: `http://localhost:8000/api`
- **响应格式**: JSON
- **字符编码**: UTF-8

## 统一响应格式

### 成功响应
```json
{
  "success": true,
  "data": {},
  "message": "操作成功"
}
```

### 失败响应
```json
{
  "success": false,
  "message": "错误信息"
}
```

---

## 一、会员管理 API

### 1.1 获取会员列表

- **接口**: `GET /members`
- **参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | page | integer | 否 | 页码（默认1） |
  | per_page | integer | 否 | 每页数量（默认10） |

- **响应示例**:
```json
{
  "success": true,
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 1,
        "name": "张三",
        "phone": "13800138001",
        "email": "zhangsan@example.com",
        "gender": "male",
        "balance": "500.00",
        "status": 1,
        "created_at": "2024-01-01T00:00:00.000000Z"
      }
    ],
    "total": 5
  },
  "message": "获取成功"
}
```

### 1.2 创建会员

- **接口**: `POST /members`
- **参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | name | string | 是 | 会员姓名（最长50字符） |
  | phone | string | 是 | 手机号（唯一） |
  | email | string | 否 | 邮箱（唯一） |
  | gender | string | 否 | 性别（male/female，默认male） |

- **请求示例**:
```json
{
  "name": "李四",
  "phone": "13800138002",
  "email": "lisi@example.com",
  "gender": "female"
}
```

### 1.3 获取会员详情

- **接口**: `GET /members/{id}`
- **响应**: 包含会员的预约记录和交易记录

### 1.4 更新会员信息

- **接口**: `PUT /members/{id}`
- **参数**: 同创建会员（所有字段可选）

### 1.5 删除会员

- **接口**: `DELETE /members/{id}`
- **说明**: 软删除

### 1.6 搜索会员

- **接口**: `GET /members/search/{keyword}`
- **说明**: 支持按姓名、手机号、邮箱搜索

---

## 二、课程管理 API

### 2.1 获取课程列表

- **接口**: `GET /courses`
- **响应**: 包含剩余名额信息

### 2.2 创建课程

- **接口**: `POST /courses`
- **参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | name | string | 是 | 课程名称 |
  | instructor | string | 否 | 教练姓名 |
  | capacity | integer | 否 | 课程容量（默认20） |
  | price | decimal | 是 | 课程价格 |
  | schedule_time | datetime | 是 | 课程时间 |
  | duration | integer | 否 | 课程时长（分钟，默认60） |

- **请求示例**:
```json
{
  "name": "瑜伽基础课",
  "instructor": "李教练",
  "capacity": 15,
  "price": 80.00,
  "schedule_time": "2024-01-15 09:00:00",
  "duration": 60
}
```

### 2.3 获取课程详情

- **接口**: `GET /courses/{id}`
- **响应**: 包含已预约会员列表

### 2.4 更新课程

- **接口**: `PUT /courses/{id}`

### 2.5 删除课程

- **接口**: `DELETE /courses/{id}`
- **说明**: 有已确认预约的课程无法删除

---

## 三、预约管理 API

### 3.1 获取预约列表

- **接口**: `GET /bookings`

### 3.2 创建预约

- **接口**: `POST /bookings`
- **参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | member_id | integer | 是 | 会员ID |
  | course_id | integer | 是 | 课程ID |

- **业务规则**:
  1. 检查会员状态（必须为激活状态）
  2. 检查课程容量（必须有剩余名额）
  3. 检查会员余额（必须大于等于课程价格）
  4. 检查重复预约（同一会员不能重复预约同一课程）
  5. 自动扣减余额并记录消费

- **请求示例**:
```json
{
  "member_id": 1,
  "course_id": 2
}
```

### 3.3 获取会员预约记录

- **接口**: `GET /bookings/member/{memberId}`

### 3.4 取消预约

- **接口**: `DELETE /bookings/{id}`
- **说明**: 自动退款至会员账户

---

## 四、交易记录 API

### 4.1 获取交易列表

- **接口**: `GET /transactions`
- **参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | type | string | 否 | 交易类型（recharge/consume） |
  | start_date | date | 否 | 开始日期 |
  | end_date | date | 否 | 结束日期 |
  | per_page | integer | 否 | 每页数量 |

### 4.2 获取会员交易记录

- **接口**: `GET /transactions/member/{memberId}`

### 4.3 会员充值

- **接口**: `POST /transactions/recharge`
- **参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | member_id | integer | 是 | 会员ID |
  | amount | decimal | 是 | 充值金额（必须>0） |
  | description | string | 否 | 备注说明 |

- **请求示例**:
```json
{
  "member_id": 1,
  "amount": 500.00,
  "description": "账户充值"
}
```

---

## 错误码说明

| HTTP状态码 | 说明 |
|-----------|------|
| 200 | 请求成功 |
| 201 | 创建成功 |
| 400 | 业务逻辑错误（如余额不足、名额已满） |
| 404 | 资源不存在 |
| 422 | 参数验证失败 |
| 500 | 服务器内部错误 |

---

## 使用示例

### 完整流程：会员预约课程

```bash
# 1. 创建会员
curl -X POST http://localhost:8000/api/members \
  -H "Content-Type: application/json" \
  -d '{"name":"测试会员","phone":"13900000001"}'

# 2. 会员充值
curl -X POST http://localhost:8000/api/transactions/recharge \
  -H "Content-Type: application/json" \
  -d '{"member_id":1,"amount":500}'

# 3. 预约课程
curl -X POST http://localhost:8000/api/bookings \
  -H "Content-Type: application/json" \
  -d '{"member_id":1,"course_id":1}'

# 4. 查看预约记录
curl http://localhost:8000/api/bookings/member/1
```

---

## 注意事项

1. 所有金额字段精度为小数点后2位
2. 时间格式统一使用 ISO 8601 格式
3. 预约和充值操作使用数据库事务保证原子性
4. 手机号和邮箱必须唯一
5. 软删除的会员数据仍保留在数据库中
