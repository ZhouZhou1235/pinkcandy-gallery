// 登录

import { RegisterForm } from "../component/form/RegisterForm";
import { LoginForm } from "../component/form/LoginForm";
import { ResetPasswordForm } from "../component/form/ResetPasswordForm";
import { GArea, PageTitle } from "../code/vars";
import { useEffect, useState } from "react";
import { Footer } from "../component/Footer";

export function Login() {
    const [activePanel, setActivePanel] = useState<'login' | 'register' | 'reset'>('login');
    useEffect(() => { document.title = PageTitle.login }, []);

    return (
        <>
            <div className="container min-vh-100 d-flex flex-column">
                <div className="row g-0 flex-grow-1 justify-content-center align-items-center py-4">
                    <div className="col-12 col-lg-11 col-xl-10">
                        <div className="row g-0 mx-auto" style={{ maxWidth: "1080px" }}>
                            <div className="col-lg-8 d-none d-lg-flex align-items-center justify-content-center p-4">
                                <img
                                    src={GArea.loginPageURL}
                                    alt="login"
                                    className="img-fluid"
                                    style={{ maxWidth: "100%", maxHeight: "620px", objectFit: "contain" }}
                                />
                            </div>

                            <div className="col-12 col-lg-4 d-flex flex-column justify-content-center bg-white card shadow-sm rounded-3">
                                <div className="p-4 p-md-5">
                                    <div className="text-center mb-4">
                                        <img
                                            src={GArea.titleURL}
                                            alt="logo"
                                            className="img-fluid"
                                            style={{ maxWidth: "240px" }}
                                        />
                                    </div>
                                    <ul className="nav nav-tabs nav-fill mb-4">
                                        <li className="nav-item">
                                            <button
                                                className={`nav-link ${activePanel === 'login' ? 'active' : ''}`}
                                                onClick={() => setActivePanel('login')}
                                            >
                                                登录
                                            </button>
                                        </li>
                                        <li className="nav-item">
                                            <button
                                                className={`nav-link ${activePanel === 'register' ? 'active' : ''}`}
                                                onClick={() => setActivePanel('register')}
                                            >
                                                注册
                                            </button>
                                        </li>
                                        <li className="nav-item">
                                            <button
                                                className={`nav-link ${activePanel === 'reset' ? 'active' : ''}`}
                                                onClick={() => setActivePanel('reset')}
                                            >
                                                重设密码
                                            </button>
                                        </li>
                                    </ul>
                                    <div className="tab-content">
                                        {activePanel === 'login' && <LoginForm />}
                                        {activePanel === 'register' && <RegisterForm />}
                                        {activePanel === 'reset' && <ResetPasswordForm />}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <Footer />
            </div>
        </>
    );
}