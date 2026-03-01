<?php
class HomeController
{
    // Trang chủ
    function index()
    {
        $conds = [];
        $page = 1;
        $item_per_page = 4;
        //1. Lấy 4 sản phẩm nổi bật để đổ ra view
        // Sắp xếp theo featured giảm dần và lấy 4 sản phẩm đầu tiên
        // SELECT * FROM view_product ORDER BY featured DESC LIMIT 0,4
        $sorts = ['featured' => 'DESC'];
        $productRepository = new ProductRepository();
        $featuredProducts = $productRepository->getBy($conds, $sorts, $page, $item_per_page);

        //2. Lấy 4 sản phẩm mới nhất để đổ ra view
        // Sắp xếp theo created_date giảm dần và lấy 4 sản phẩm đầu tiên
        // SELECT * FROM view_product ORDER BY created_date DESC LIMIT 0,4
        $sorts = ['created_date' => 'DESC'];
        $productRepository = new ProductRepository();
        $latestProducts = $productRepository->getBy($conds, $sorts, $page, $item_per_page);

        // 3. Hiển thị sản phẩm theo danh mục
        // Mục tiêu là cần xây dựng cấu trúc dữ liệu phù hợp để đỗ ra view
        // Dữ liệu: danh sách danh mục. Mỗi danh mục bao gồm tên danh mục và danh sách sản phẩm có liên quan
        $categoryProducts = [];

        $categoryRepository = new CategoryRepository();
        $categories = $categoryRepository->getAll(); //chứa các danh mục

        foreach ($categories as $category) {
            // tên danh mục
            $categoryName = $category->getName();
            // danh sách sản phẩm liên quan đến danh mục đó
            $sorts = [];
            $conds = [
                // cột trong bảng product
                'category_id' => [
                    'type' => '=',
                    'val' => $category->getId() //3
                ]
            ];
            // SELECT * FROM view_product WHERE category_id=3 LIMIT 0,4
            $products = $productRepository->getBy($conds, $sorts, $page, $item_per_page);

            // Thêm vào cấu trúc dữ liệu để chuẩn bị đỗ ra view
            // Dấu [] bên trái dấu bằng nghĩa là thêm 1 phần tử vào cuối danh sách
            $categoryProducts[] = [
                'categoryName' => $categoryName,
                'products' => $products
            ];
        }

        require ABSPATH_SITE . 'view/home/index.php';
    }
}
