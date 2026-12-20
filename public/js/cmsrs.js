const { createApp, ref, reactive, onMounted } = Vue;

createApp({
    setup() {
        // Reactive data
        const total = ref(0);
        const deliver_price = ref(0);
        const total_add_deliver_sanit = ref(0);
        const total_sanit = ref(0);
        const cart = reactive([]);
        const cart_length = ref(0);
        const products = ref([]);
        const results = ref([]);
        const comment = ref("");
        const comments = ref([]);
        const page_id = ref("");
        const lang = ref("");
        const page = reactive({});
        const images = ref([]);
        const is_shop = ref(false);
        const is_demo = ref(false);
        const commented = ref(false);

        // Contact form data
        const email = ref("");
        const emailErr = ref("");
        const message = ref("");
        const messageErr = ref("");
        const messageInfo = ref("");

        const currency = ref("");

        // On mounted, initialize data
        onMounted(() => {
            const el = document.querySelector("#page_id");
            page_id.value = el ? el.dataset.pageId : "";

            const el2 = document.querySelector("#lang");
            lang.value = el2 ? el2.dataset.lang : "";

            const el3 = document.querySelector("#is_shop");
            is_shop.value = el3 ? el3.dataset.isShop : false;

            const el4 = document.querySelector("#commented");
            commented.value = el4 ? parseInt(el4.dataset.commented) : false;

            const el5 = document.querySelector("#is_demo");
            is_demo.value = el5 ? el5.dataset.isDemo : false;

            const el6 = document.querySelector("#currency");
            currency.value = el6 ? el6.dataset.currency : false;

            if (page_id.value && commented.value) {
                axios.get("/api/comments/" + page_id.value).then((response) => {
                    comments.value = response.data.data;
                });
            }

            if (is_shop.value) {
                const storedCart = JSON.parse(localStorage.getItem("cart") || "[]");

                cart.splice(0, cart.length, ...storedCart); 

                const deliverOldPrice = document.getElementById(
                    "deliver-old-price",
                );
                if (deliverOldPrice) {
                    deliver_price.value =
                        parseInt(deliverOldPrice.value, 10) || 0;
                }

                updateCart();
            }
        });
        
        // Methods
        // todo - get logic from backend
        //see (old) : App\Services\Cmsrs\Helpers\PriceHelperService - start
        //see: App\Services\Cmsrs\ProductService
        const getPriceDescriptionWrap = (price) => {
            return getPriceDescription(price, currency.value);
        };

        const getPriceDescription = (price, currency) => {
            const priceInUnits = price / 100;
            const formattedPrice = new Intl.NumberFormat('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(priceInUnits);

            const currencySymbols = {
              USD: '$',
              EUR: '€',
              GBP: '£',
              PLN: 'zł',
              // Add more currencies as needed
            };
      
            const symbol = currencySymbols[currency] || currency;
            //return `${symbol}${formattedPrice}`;
      
            if (currency === 'USD') {
              return `${symbol}${formattedPrice}`;
            } else if (currency === 'PLN') {
              return `${formattedPrice} ${symbol}`;
            } else {
              return `${symbol}${formattedPrice}`;
            }
        };        
        //see: App\Services\Cmsrs\Helpers\PriceHelperService - stop

        const addComment = (event) => {
            if (is_demo.value) {
                event.preventDefault();
                demoAlert();
                return false;
            }
            if (!comment.value.length) {
                return false;
            }

            let content = comment.value;
            axios
                .post("/api/comments/" + page_id.value, {
                    content: comment.value,
                })
                .then((response) => {
                    comments.value.unshift({ content: content });
                })
                .catch(() => {
                    alert("err - add post");
                });
            comment.value = "";
            event.preventDefault();
            return false;
        };

        const contact = (event) => {
            if (is_demo.value) {
                event.preventDefault();
                demoAlert();
                return false;
            }
            event.preventDefault();

            function sendMsg(_token) {
                axios
                    .post("/api/contact/" + lang.value, {
                        email: email.value,
                        token: _token,
                        message: message.value,
                    })
                    .then((response) => {
                        if (response.data.success) {
                            messageInfo.value = response.data.message;
                            email.value = "";
                            emailErr.value = "";
                            message.value = "";
                            messageErr.value = "";
                        } else {
                            emailErr.value = response.data.error.email
                                ? response.data.error.email[0] || ""
                                : "";
                            messageErr.value = response.data.error.message
                                ? response.data.error.message[0] || ""
                                : "";
                        }
                    })
                    .catch(() => {
                        alert("err - contact form");
                    });
            }

            if (typeof rePublic !== "undefined") {
                grecaptcha.ready(function () {
                    grecaptcha
                        .execute(rePublic, { action: "submit" })
                        .then((token) => {
                            sendMsg(token);
                        });
                });
            } else {
                sendMsg("");
            }

            return false;
        };

        const clearMessageInfo = () => {
            messageInfo.value = "";
        };

        const toglebasket = () => {
            const basket = document.getElementById("appbasket");
            basket.style.display =
                basket.style.display === "none" ? "block" : "none";
        };

        let cartRequestId = 0; // prevent race conditions in async requests

        const updateCart = async () => {
            const requestId = ++cartRequestId;
            const cartData = cart.map(({ id, qty }) => ({ id, qty }));

            cart_length.value = cartData.length;
            localStorage.setItem("cart", JSON.stringify(cartData));
            saveCartToPost(cartData);

            try {
                const response = await axios.post("/api/cart/prepare", {
                    cart: cartData,
                    lang: lang.value,
                });

                if (requestId !== cartRequestId) return;

                cart.splice(0, cart.length, ...response.data.cart);
                localStorage.setItem(
                    "cart",
                    JSON.stringify(
                        response.data.cart.map(({ id, qty }) => ({ id, qty })),
                    ),
                );
                total.value = response.data.total;
                cart_length.value = cart.length;
                total_sanit.value = response.data.total_description;
                total_add_deliver_sanit.value = calculateTotalAddDeliverSanit(
                    total.value,
                    deliver_price.value,
                );
                saveCartToPost(cart);
            } catch (error) {
                if (requestId === cartRequestId) {
                    console.error("Cart synchronization error:", error);
                }
            }
        };

        const addToCart = (product) => {
            const existingItem = cart.find(
                (cartItem) => cartItem.id === product.id,
            );
            if (existingItem) {
                existingItem.qty++;
            } else {
                cart.push({ id: product.id, qty: 1 });
            }
            updateCart();
        };

        const increment = (item) => {
            const existingItem = cart.find(
                (cartItem) => cartItem.id === item.id,
            );
            if (existingItem) {
                existingItem.qty++;
                updateCart();
            }
        };

        const decrement = (item) => {
            const index = cart.findIndex((cartItem) => cartItem.id === item.id);
            if (index !== -1) {
                cart[index].qty--;
                if (cart[index].qty === 0) {
                    cart.splice(index, 1);
                }
                updateCart();
            }
        };

        const saveCartToPost = (cart) => {
            const basketStorage = document.getElementById("basket-storage");
            if (basketStorage) {
                basketStorage.innerHTML = "";
                cart.forEach((item, index) => {
                    const inputId = document.createElement("INPUT");
                    inputId.type = "hidden";
                    inputId.name = `products[${index}][id]`;
                    inputId.value = item.id;

                    const inputQty = document.createElement("INPUT");
                    inputQty.type = "hidden";
                    inputQty.name = `products[${index}][qty]`;
                    inputQty.value = item.qty;

                    basketStorage.appendChild(inputId);
                    basketStorage.appendChild(inputQty);
                });
            }
        };

        const pay = () => {
            window.location.pathname = `/${lang.value}/checkout`; // Adjust `lang` if necessary
            //window.location.pathname = lang.value ? `/${lang.value}/checkout` : `/checkout`; // Adjust `lang` if necessary
        };

        const deliver = (deliver) => {
            deliver_price.value = parseInt(deliver, 10);
            total_sanit.value = getPriceDescriptionWrap( total.value );
            total_add_deliver_sanit.value = calculateTotalAddDeliverSanit(
                total.value,
                deliver_price.value,
            );
        };

        const calculateTotalAddDeliverSanit = (total, deliverPrice) => {
            const ret = getPriceDescriptionWrap(total + deliverPrice);
            return ret;
        };

        const demoAlert = () => {
            alert(
                "We're sorry, but this action is not available in the demo version.",
            );
        };

        const checkout = (event) => {
            if (is_demo.value) {
              event.preventDefault();
              demoAlert();
              return false;
            }
          };        

        return {
            total,
            deliver_price,
            total_add_deliver_sanit,
            cart,
            cart_length,
            products,
            results,
            comment,
            comments,
            page_id,
            lang,
            page,
            images,
            is_shop,
            is_demo,
            commented,
            total_sanit,                        

            email,
            emailErr,
            message,            
            messageInfo,
            messageErr,

            clearMessageInfo,
            toglebasket,
            addComment,
            contact,
            addToCart,
            calculateTotalAddDeliverSanit,
            demoAlert,
            saveCartToPost,
            increment,
            decrement,
            pay,
            deliver,
            checkout,
        };
    },
}).mount("#appall");
