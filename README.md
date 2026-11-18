<p align="center">
    <img src="/frontend/public/images/title.png" alt="logo" width="50%">
</p>


# 幻想动物画廊
**网站 https://gallery.pinkcandy.top** <br />
**后台 https://gallery-system.pinkcandy.top** <br />


## 描述
幻想动物画廊是周周开发的毛茸茸主题艺术图站，用于和好友分享作品。<br />
本网站为周周在校学习计算机技术而编写的代表作，欢迎交流学习。<br />
技术栈：TypeScript, JavaScript, PHP, React, Slim, SQLite<br />


## 开发
准备开发环境：node.js运行时, php环境<br />
配置 `frontend/src/code/config.ts`<br />
配置 `backend/config/config.php`<br />
分别启动后端和前端服务<br />
首次运行会自动创建数据库，也可手动用 backend/database/init.php 创建。<br />
参考命令：<br>
```bash
cd path/to/backend
composer install
php database/init.php
php -S localhost:8082
cd path/to/frontend
npm install
npm run dev
```


## 部署
周周的部署方式为选择nginx服务器，使用1panel面板管理。<br />
将前端编译为html+css+js产物，放到前端web服务项目文件夹，web服务需配置反向代理。<br />
后端无需编译，源代码直接放到后端web服务项目文件夹，编写配置使所有请求都由 index.php 处理。<br/>
参考命令和配置：<br>
```bash
npm run build
```
```nginx
# 反向代理
location /api/ {
    proxy_pass http://127.0.0.1:8082/;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
}
# index.php 处理请求
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```
