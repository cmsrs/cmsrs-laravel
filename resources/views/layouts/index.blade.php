<!doctype html>
<html>
<head>
   @include('includes.head')
   @includeIf('includes.mysite')   
   <script>
      var slider_images = <?php echo json_encode( !empty($slider_images) ? $slider_images : []) ?>;
   </script>

</head>
<body>
   @php
      $is_slider = !empty($slider_images) && is_array($slider_images) && count($slider_images) > 0;
   @endphp

   <div id="appall" v-cloak>

      @include('includes.header')

      <main role="main" class="pt-5 mb-5">
      @yield('content')

      @if( $is_slider )
         <div class="container mt-5">
            <div id="slidecontainer"></div>
         </div>
      @endif

      @if( !empty($boxes) )
      <div class="mt-5 container">
         <div class='row'>
              <div class='col-md-4'>
               <h3>
                  {{ $demoMainPageBoxes['title1'] ?? '' }}
               </h3>
                <p>
                  {{ $demoMainPageBoxes['box1'] ?? '' }}
                </p>
              </div>
              <div class='col-md-4'>
               <h3>
                  {{ $demoMainPageBoxes['title2'] ?? '' }}
               </h3>
                <p>
                  {{ $demoMainPageBoxes['box2'] ?? '' }}
                </p>
              </div>
              <div class='col-md-4'>
               <h3>
                  {{ $demoMainPageBoxes['title3'] ?? '' }}
               </h3>
                <p>
                  {{ $demoMainPageBoxes['box3'] ?? '' }}
                </p>
              </div>
         </div>
      </div>    
      @endif

      </main><!-- /.container -->
   </div>
   <style>
      [v-cloak] {
         display: none !important;
      }
   </style>   

@if( $is_slider )
   <script type="application/javascript" src="/js/slider.js"></script>  
@endif
<script type="application/javascript" src="/js/lib/vue.global.min.js"></script>
<script type="application/javascript" src="/js/lib/axios.min.js"></script>
<script type="application/javascript" src="/js/cmsrs.js"></script>  


@include('includes.footer')
@includeIf('includes.mysitefooter')
</body>
</html>
