// 关于

import { useEffect } from "react";
import { GArea, PageTitle } from "../code/vars";
import { Footer } from "../component/Footer";

export function About() {
    useEffect(() => {
        document.title = PageTitle.about;
    }, []);
    return (
        <>
            <div className="container py-5">
                <div className="mx-auto" style={{ maxWidth: "720px" }}>
                    <div className="text-center mb-4">
                        <img
                            src={GArea.titleURL}
                            alt="幻想动物画廊"
                            style={{ maxWidth: "320px", width: "100%" }}
                        />
                    </div>
                    <h1 className="h4 text-center mb-4 fw-normal">
                        毛茸茸艺术图站，展示各类拟人小动物绘画作品。
                    </h1>
                    <div className="text-secondary lh-lg" style={{ fontSize: "0.95rem" }}>
                        <p className="mb-3">
                            幻想动物画廊是周周开发的毛茸茸主题艺术图站，用于和好友分享作品。本网站为周周在校学习计算机技术而编写的代表作，欢迎交流学习。
                        </p>
                        <p className="mb-3">
                            禁止发布限制级、敏感政治内容，猎奇恐怖、暴力等不适内容，以及未经授权的作品转载。
                        </p>
                        <p className="mb-3">
                            幻想动物画廊的所有内容均由用户自行上传和发布。本网站仅提供信息存储服务，不对用户发布的内容承担任何法律责任。如发现违规内容，请及时联系管理员处理。
                        </p>
                        <p className="mb-0">
                            粉糖网站：pinkcandy.top
                            开发者邮箱：1479499289@qq.com
                        </p>
                    </div>
                </div>
                <Footer />
            </div>
        </>
    );
}
