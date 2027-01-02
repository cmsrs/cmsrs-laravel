############
#
# NOTE:
# This script is part of the installation documentation
# and is used during the installation process (this command: cmsrs:load-welcome-page).
#
############


if [ -n "${1:-}" ]; then
    PRODUCT_COUNT="$1"
else
    PRODUCT_COUNT=88
fi


sudo rm -rf public/images/page
sudo rm -rf public/images/product
./rs/go/go_privilege.sh 
#./go_create_admin.sh


./rs/go/go_clear_all_cache.sh
php artisan migrate:fresh
php artisan db:seed


###without demo data - start (comment  this line)
#first delete image and then generate imgs products (save in storage/app/demo/realistic/products), and products.json file, parameters: count of products to generate, 88 is the default value - in the installer cmsrs, you can change it to any number you want
php artisan cmsrs:generate-realistic-products "$PRODUCT_COUNT"

# without parameter, it will generate products form storage/app/demo/realistic/products (and it is a realistic mode)
php artisan cmsrs:load-demo-data
#php artisan cmsrs:load-demo-data realistic 88

#generate images and products.json file is not needed
#generate only 8 products
#php artisan cmsrs:load-demo-data simple
###without demo data - stop

php artisan cache:clear
php artisan cmsrs:create-site-map
php artisan cmsrs:create-cache-enable-file
php artisan clear-realistic-products-from-storage

