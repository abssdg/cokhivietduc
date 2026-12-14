<?php /* Header dung chung - sua tai day de ap dung cho toan site */ ?>
<header>
        <!-- TOP HEADER -->
        <div class="header-top">
            <div class="top-container">

                <a href="trangchu.php" class="logo">
                    <img src="../assets/images/logo.png" alt="INOX VIỆT ĐỨC">
                </a>

                <form class="search-box" action="sanpham.php" method="get" role="search" id="siteSearchForm">
                    <input type="search" name="q" id="siteSearchInput"
                           placeholder="Bạn cần tìm kiếm sản phẩm nào ..."
                           aria-label="Tìm kiếm sản phẩm">
                    <button type="submit" aria-label="Tìm kiếm">⌕</button>
                </form>

                <div class="top-links">
                    <a href="huongdan.php">Hướng dẫn</a>
                    <span class="divider">|</span>
                    <a href="chinhsach.php">Chính sách</a>
                </div>

            </div>
        </div>

        <!-- BOTTOM HEADER -->
        <div class="header-bottom">
            <div class="nav-container">

                <a href="#" class="category-btn">
                    <img src="../assets/icons/category-icon.png" alt="Danh mục sản phẩm">
                    DANH MỤC SẢN PHẨM
                    <span class="category-arrow" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 14 14" fill="none"><path d="M2.5 5.5 7 10 11.5 5.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                </a>

                <nav class="nav-menu">
                    <a href="trangchu.php">Trang chủ</a>
                    <a href="gioithieu.php">Về chúng tôi</a>
                    <a href="sanpham.php?moi=1">Sản phẩm mới</a>
                    <a href="dichvu.php">Dịch vụ</a>
                    <a href="tintuc.php">Tin tức</a>
                    <a href="lienhe.php">Liên hệ</a>
                </nav>

                <a href="tel:0938524622" class="hotline">
                    <img src="../assets/icons/phone-icon.png" alt="Số điện thoại">
                    0938 524 622
                </a>

            </div>
        </div>
    </header>
