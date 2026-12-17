sudo rm -rf public/images/page
sudo rm -rf public/images/product
./rs/go/go_privilege.sh 
#./go_create_admin.sh


./rs/go/go_clear_all_cache.sh
php artisan migrate:fresh
php artisan db:seed


###without demo data - start (comment  this line)
# generate imgs products (save in storage/app/demo/realistic/products), and products.json file, parameters: count of products to generate, 64 is the default value, you can change it to any number you want
php artisan cmsrs:generate-realistic-products 64
php artisan cmsrs:load-demo-data

#generate images and products.json file is not needed
#php artisan cmsrs:load-demo-data simple
###without demo data - stop

php artisan cache:clear
php artisan cmsrs:create-site-map
php artisan cmsrs:create-cache-enable-file
php artisan clear-realistic-products-from-storage

