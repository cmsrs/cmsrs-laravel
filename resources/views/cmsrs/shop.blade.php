@extends('layouts.default')
@section('content')

  <h1 class="mb-4 mt-3">{{$h1_title}}</h1>


  <!-- z tad to bedzie trzeba wywalic -- ale na razie zostawiam -- bedzie tylkko wyszukiewarak w headerze -->
  @if(!empty($isProductSearch))
    <form method="GET" action="{{ url()->current() }}" class="mt-4 mb-4">
      <div class="input-group">
        <input type="search" name="search" value="{{ $productSearch }}" class="form-control rounded" placeholder="{{ __('Search products') }}" aria-label="{{ __('Search') }}" />
        <input type="hidden" name="page" value="1">
        <button type="submit" class="btn btn-outline-primary">{{ __('Search') }}</button>
      </div>
    </form>
  @endif

  <div id="app">

      <div class="container">
        <div class="row">
          <div class="col">
            @if( !empty($product) )
              <div class="container">
                <div class="row">
                  <div class="col">
                  <div class="mt-3 mb-3">
                  {{ __('Category') }}: <a href="{{ $page_url }}">{{ $h1_title}}</a>
                  </div>
                  @if( !empty($product['images']) &&  !empty($product['images'][0]) )
                      <x-show-image :image="$product['images'][0]" :lang="$lang"  />
                  @endif
                    <ul class="mt-3 mb-3 list-unstyled">
                      @if( config('cmsrs.demo') )
                      <li class="product-test">{{ __('Test Product') }}</li>
                      @endif
                      <li>{{ __('Name') }}: {{$product['product_name'][$lang] }}</li>
                      <li>Sku: {{$product['sku']}}</li>
                      <li>{{ __('Price') }}: <span class="product-price">{{$product['price_description'] }}</span></li>
                      <li class="mt-2 mb-2 text-justify">{{$product['product_description'][$lang] }}</li>
                    </ul>
                    @php
                      $id =  $product['id'];
                      $name = $product['product_name'][$lang];
                      $price = $product['price'];
                    @endphp
                    <button v-on:click="addToCart({ id: {{$id}}, name: '{{$name}}', price: {{$price}} })" class="add-to-cart btn">{{ __('Add to Cart') }}</button>
                  </div>

              <!--product basket - start -->
              <div class="col">
                  &nbsp;
                </div>            
                <div class="col mp-3">
                  {{ __('SHOPPING CART') }}:
                  <ul>
                    <li class="mt-2" v-for="item in cart" v-bind:key="item.id">              
                      <div>@{{ item.name }}</div>
                      <span>@{{ item.price_description }}  x @{{ item.qty }}</span>
                      <div class="button-group">
                      <button class="btn" v-on:click="increment(item)">+</button>
                      <button class="btn" v-on:click="decrement(item)">-</button>
                      </div>
                    </li>
                  </ul>

                  <div v-if="cart.length">
                    <div class="cart-total">{{ __('Total') }}: @{{ total_sanit }} </div>
                    <br/><br/>
                    <button class="btn" v-on:click="pay()">{{ __('Pay') }}</button>
                  </div>

                </div>
              <!--product basket - stop -->


                </div>
              </div>


            @else
              
              <form method="GET" action="{{ url()->current() }}" class="row mb-4 align-items-end">
                <input type="hidden" name="page" value="1">

                <!-- moze to trzeba wywalic -- tego if -- bo bedzie tylko jedna wyszukiwarka w hederze -->
                @if(!empty($isProductSearch) && $productSearch !== null)
                  <input type="hidden" name="search" value="{{ $productSearch }}">
                @endif
                <div class="col-sm-5 col-md-4">
                  <label for="product-sort-by" class="form-label">{{ __('Sort by') }}</label>
                  <select id="product-sort-by" name="sort_by" class="form-select" onchange="this.form.submit()">
                    <option value="created_at" @selected($productSortBy === 'created_at')>{{ __('Created at') }}</option>
                    <option value="updated_at" @selected($productSortBy === 'updated_at')>{{ __('Updated at') }}</option>
                    <option value="name" @selected($productSortBy === 'name')>{{ __('Name') }}</option>
                    <option value="price" @selected($productSortBy === 'price')>{{ __('Price') }}</option>
                  </select>
                </div>
                <div class="col-sm-5 col-md-4">
                  <label for="product-sort-direction" class="form-label">{{ __('Sort direction') }}</label>
                  <select id="product-sort-direction" name="sort_direction" class="form-select" onchange="this.form.submit()">
                    <option value="asc" @selected($productSortDirection === 'asc')>{{ __('Ascending') }}</option>
                    <option value="desc" @selected($productSortDirection === 'desc')>{{ __('Descending') }}</option>
                  </select>
                </div>
              </form>

              @if(empty($products))
                <p class="alert alert-info" role="status">{{ __('Not products found') }}</p>
              @endif

              <div class="container">
                @php $i = 0; @endphp
                @foreach($products as $product)
                @php  $ifRow = !($i%2); @endphp
                @if($ifRow)
                  <div class="row mb-5">
                @endif
                  <div class="col">
                    <br>
                    @if( !empty($product['images']) &&  !empty($product['images'][0]) )
                      <a href="{{$product['url_product'][$lang] }}">
                        <x-show-image :image="$product['images'][0]" :lang="$lang"  class="m-3"/>
                      </a>
                    @endif
                    <ul class="ms-3 list-unstyled">
                      @if( config('cmsrs.demo') )                      
                      <li class="product-test">{{ __('Test Product') }}</li>
                      @endif
                      <li>{{ __('Name') }}: <a href="{{$product['url_product'][$lang] }}">{{$product['product_name'] }}</a></li>
                      <li>Sku: {{$product['sku']}}</li>
                      <li>{{ __('Price') }}: <span class="product-price">{{$product['price_description'] }}</span></li>
                    </ul>
                    @php
                      $id =  $product['id'];
                      $name = $product['product_name'];
                      $price = $product['price'];
                    @endphp
                    <button v-on:click="addToCart({ id: {{$id}}, name: '{{$name}}', price: {{$price}} })" class="add-to-cart btn ms-3">{{ __('Add to Cart') }}</button>
                  </div>

                @if(!$ifRow)
                </div>
                @endif

                @php $i++; @endphp
                @endforeach
              </div>

              @if(($productPagination['last_page'] ?? 1) > 1)
                <nav aria-label="{{ __('Product pagination') }}">
                  <ul class="pagination">
                    <li class="page-item {{ $productPagination['current_page'] <= 1 ? 'disabled' : '' }}">
                      @if($productPagination['current_page'] > 1)
                        <a class="page-link" href="{{ url()->current() . '?' . http_build_query(array_merge(request()->query(), ['page' => $productPagination['current_page'] - 1])) }}">{{ __('Previous') }}</a>
                      @else
                        <span class="page-link">{{ __('Previous') }}</span>
                      @endif
                    </li>
                    <li class="page-item disabled">
                      <span class="page-link">{{ $productPagination['current_page'] }} / {{ $productPagination['last_page'] }}</span>
                    </li>
                    <li class="page-item {{ $productPagination['current_page'] >= $productPagination['last_page'] ? 'disabled' : '' }}">
                      @if($productPagination['current_page'] < $productPagination['last_page'])
                        <a class="page-link" href="{{ url()->current() . '?' . http_build_query(array_merge(request()->query(), ['page' => $productPagination['current_page'] + 1])) }}">{{ __('Next') }}</a>
                      @else
                        <span class="page-link">{{ __('Next') }}</span>
                      @endif
                    </li>
                  </ul>
                </nav>
              @endif
            @endif

          </div>






        </div>
      </div>

  </div> <!-- div app -->  
  
@stop
