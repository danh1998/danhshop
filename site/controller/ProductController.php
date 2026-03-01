<?php
class ProductController
{
    // Hiển thị danh sách sản phẩm (trang sản phẩm)
    function index($category_id = null)
    {
        $page = $_GET['page'] ?? 1;
        $conds = [];
        $sorts = [];
        $item_per_page = 10;
        $productRepository = new ProductRepository();

        // Tìm kiếm theo danh mục
        // vd: category_id=5
        if ($category_id) {
            $conds = [
                'category_id' => [
                    'type' => '=',
                    'val' => $category_id  //5
                ]
            ];
            // SELECT * FROM view_product WHERE category_id=5
        }

        // Tìm kiếm sản phẩm theo khoảng giá:
        // price-range=100000-200000
        $price_range = $_GET['price-range'] ?? null;
        if ($price_range) {
            $temp = explode('-', $price_range);
            $start_price = $temp[0];
            $end_price = $temp[1];
            $conds['sale_price'] = [
                    'type' => 'BETWEEN',
                    'val' => "$start_price AND $end_price"  //100000 AND 200000
                
            ];
            // SELECT * FROM view_product WHERE sale_price BETWEEN 100000 AND 200000

            // price-range=1000000-greater
            if ($end_price == 'greater') {
                $conds['sale_price'] = [
                        'type' => '>=',
                        'val' => $start_price  //1000000
                    
                ];
            }
            // SELECT * FROM view_product WHERE sale_price >= 1000000
        }

        // Tìm kiếm theo từ khóa 
        // ?search=kem
        $search = $_GET['search'] ?? null;
        if ($search) {
            $conds = [
                'name' => [
                    'type' => 'LIKE',
                    'val' => "'%$search%'"  //"'%kem%'"
                ]
            ];
            // SELECT * FROM view_product WHERE name LIKE '%kem%'
        }

        // Sắp xếp
        // sort=price-asc
        $sort = $_GET['sort'] ?? null;
        if ($sort) {
            // bảng ánh xạ
            $map = [
                'price' => 'sale_price',
                'alpha' => 'name',
                'created' => 'created_date'
            ];
            $temp = explode('-', $sort);
            $colName = $map[$temp[0]]; //price -> sale_price
            $order = strtoupper($temp[1]); //asc -> ASC
            $sorts = [
                $colName => $order
            ];

            // SELECT * FROM view_product ORDER BY sale_price ASC
        }

        $products = $productRepository->getBy($conds, $sorts, $page, $item_per_page);

        $categoryRepository = new CategoryRepository();
        $categories = $categoryRepository->getAll(); //chứa các danh mục

        // số trang = số lượng sản phẩm theo tiêu chí chia cho số lượng sản phẩm mỗi trang và làm tròn lên
        $totalProductNumber = $productRepository->getByNumber($conds);

        // ceil() là hàm làm tròn lên, floor() là hàm làm tròn xuống
        $totalPage = ceil($totalProductNumber / $item_per_page); 

        // Bật chọn khoảng giá
        $showPriceRange = true;

        require ABSPATH_SITE . 'view/product/index.php';
    }

    function detail($id)
    {
        $productRepository = new ProductRepository();
        $product = $productRepository->find($id);
        // Tìm sản phẩm có liến quan
        $category_id = $product->getCategoryId();
        $conds = [
            'category_id' => [
                'type' => '=',
                'val' => $category_id //3
            ],
            'id' => [
                'type' => '!=',
                'val' => $id //4
            ]
        ];
        // SELECT * FROM view_product WHERE category_id=3 AND id != 4

        $relatedProducts = $productRepository->getBy($conds);

        $categoryRepository = new CategoryRepository();
        $categories = $categoryRepository->getAll(); //chứa các danh mục

        // Tắt chọn khoảng giá
        $showPriceRange = false;
        require ABSPATH_SITE . 'view/product/detail.php';
    }

    function storeComment()
    {
        $commentRepository = new CommentRepository();
        $data = [];
        $data["email"] = $_POST['email'];
        $data["fullname"] = $_POST['fullname'];
        $data["star"] = $_POST['rating'];
        $data["created_date"] = date('Y-m-d H:i:s'); //2024-12-30 19:47:15
        $data["description"] = $_POST['description'];
        $data["product_id"] = $_POST['product_id'];
        $commentRepository->save($data);

        $productRepository = new ProductRepository();
        $product_id = $data["product_id"];
        $product = $productRepository->find($product_id);
        require ABSPATH_SITE . 'view/product/comments.php';
    }
}