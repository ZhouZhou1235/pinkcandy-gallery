// 留言板

import { JSX, useEffect, useState } from "react";
import { getRequest, urls } from "../code/api";
import { GArea, PageTitle } from "../code/vars";
import { toNormalDate } from "../code/utils";
import { Link } from "react-router";

export function Board() {
    const [boardItems, setBoardItems] = useState([] as JSX.Element[]);
    const [boardPage, setBoardPage] = useState(1);
    const [currentPage, setCurrentPage] = useState(1);

    function loadBoardMessages(page: number = 1) {
        const begin = (page - 1) * GArea.defaultShowNum;
        getRequest(urls.getBoradMessages + `?num=${GArea.defaultShowNum}&begin=${begin}`).then(data => {
            if (typeof data == 'object') {
                let boardMessages: any[] = data;
                let theBoardItems = boardMessages.map(item => {
                    const displayName = item.name ? item.name : item.username;
                    return (
                        <div className="col-12 col-md-6" key={item.id}>
                            <div
                                className="h-100 rounded-2 position-relative"
                                style={{
                                    background: "#fff9c4",
                                    padding: "1.1rem 1rem 0.9rem",
                                    boxShadow: "2px 3px 10px rgba(0,0,0,0.08)",
                                    transition: "transform 0.15s ease, box-shadow 0.15s ease",
                                }}
                                onMouseEnter={e => {
                                    const el = e.currentTarget as HTMLDivElement;
                                    el.style.transform = "translateY(-2px)";
                                    el.style.boxShadow = "3px 6px 18px rgba(0,0,0,0.12)";
                                }}
                                onMouseLeave={e => {
                                    const el = e.currentTarget as HTMLDivElement;
                                    el.style.transform = "translateY(0)";
                                    el.style.boxShadow = "2px 3px 10px rgba(0,0,0,0.08)";
                                }}
                            >
                                <div
                                    className="position-absolute top-0 start-0 w-100 rounded-top-2"
                                    style={{ height: 4, background: "#f9d976" }}
                                />
                                <div className="d-flex flex-wrap align-items-baseline gap-2 mb-1">
                                    <Link
                                        to={'/user/' + item.username}
                                        className="text-decoration-none fw-semibold text-dark small"
                                    >
                                        {displayName}
                                    </Link>
                                    <small className="text-muted" style={{ fontSize: "0.7rem" }}>
                                        {toNormalDate(item.time)}
                                    </small>
                                </div>
                                <p
                                    className="mb-0 text-dark"
                                    style={{
                                        whiteSpace: "pre-wrap",
                                        lineHeight: 1.5,
                                        fontSize: "0.88rem",
                                        display: "-webkit-box",
                                        WebkitLineClamp: 4,
                                        WebkitBoxOrient: "vertical",
                                        overflow: "hidden",
                                        opacity: 0.82,
                                    }}
                                >
                                    {item.content}
                                </p>
                            </div>
                        </div>
                    );
                });
                setBoardItems(theBoardItems);
            }
        });
    }

    function updateBoardPage(page: number) {
        setCurrentPage(page);
        loadBoardMessages(page);
    }

    function renderPagination() {
        if (boardPage <= 1) return null;

        const pageNumbers = [];
        const maxVisible = 5;
        let startPage = Math.max(1, currentPage - Math.floor(maxVisible / 2));
        let endPage = Math.min(boardPage, startPage + maxVisible - 1);

        if (endPage - startPage + 1 < maxVisible) {
            startPage = Math.max(1, endPage - maxVisible + 1);
        }

        for (let i = startPage; i <= endPage; i++) {
            pageNumbers.push(i);
        }

        return (
            <nav aria-label="Page navigation" className="d-flex justify-content-center mt-3">
                <ul className="pagination">
                    <li className={`page-item ${currentPage === 1 ? 'disabled' : ''}`}>
                        <button className="page-link" onClick={() => updateBoardPage(currentPage - 1)} disabled={currentPage === 1}>
                            上一页
                        </button>
                    </li>
                    {startPage > 1 && (
                        <>
                            <li className="page-item">
                                <button className="page-link" onClick={() => updateBoardPage(1)}>1</button>
                            </li>
                            {startPage > 2 && <li className="page-item disabled"><span className="page-link">...</span></li>}
                        </>
                    )}
                    {pageNumbers.map(num => (
                        <li key={num} className={`page-item ${currentPage === num ? 'active' : ''}`}>
                            <button className="page-link" onClick={() => updateBoardPage(num)}>
                                {num}
                            </button>
                        </li>
                    ))}
                    {endPage < boardPage && (
                        <>
                            {endPage < boardPage - 1 && <li className="page-item disabled"><span className="page-link">...</span></li>}
                            <li className="page-item">
                                <button className="page-link" onClick={() => updateBoardPage(boardPage)}>{boardPage}</button>
                            </li>
                        </>
                    )}
                    <li className={`page-item ${currentPage === boardPage ? 'disabled' : ''}`}>
                        <button className="page-link" onClick={() => updateBoardPage(currentPage + 1)} disabled={currentPage === boardPage}>
                            下一页
                        </button>
                    </li>
                </ul>
            </nav>
        );
    }

    useEffect(() => {
        document.title = PageTitle.board;
        loadBoardMessages(1);
        getRequest(urls.getDBRecordCount + '?table=board').then(count => {
            setBoardPage(Math.ceil(count / GArea.defaultShowNum));
        });
    }, []);

    return (
        <div className="container py-3 py-md-4">
            <div className="row g-3">
                {boardItems.length > 0 ? boardItems : (
                    <div className="col-12">
                        <div className="list-group-item text-center text-muted">暂无留言</div>
                    </div>
                )}
            </div>
            {renderPagination()}
        </div>
    );
}
