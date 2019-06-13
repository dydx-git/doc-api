<!DOCTYPE html>
<html>
  <head>
    <meta charset="utf-8">
    <title>{{ client.name }} | {{ result }}</title>


    <link href="https://fonts.googleapis.com/css?family=Roboto:300,400" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.0.0-beta.2/css/bootstrap.css" rel="stylesheet" />
    <link rel="stylesheet" href="/doc/css/invoice/itec.css">
    <script src="https://kendo.cdn.telerik.com/2017.1.118/js/jquery.min.js"></script>
    <script src="https://kendo.cdn.telerik.com/2017.1.118/js/kendo.all.min.js"></script>
    <script src="https://kendo.cdn.telerik.com/2019.2.514/js/pako_deflate.min.js"></script>
  </head>
  <body>
    <br/>
    <br/>
    <div class="container" id="myCanvas">
      <div class="row  iheader top-part">
        <div class="col-md-3" style="margin-top: 3%">
          <span id="company" data-id="iTec"><img src="/doc/img/itec-logo.webp" alt="Company Logo" height="50px"></span>
        </div>

        {% if client.paym != 'Check' %}
            {% if client.paym == 'Transaction' %}
                {% set percent = 3.2 %}
            {% elseif client.paym == 'PayPal' %}
                {% set percent = 2.9 %}
            {% elseif client.paym == 'Credit Card' %}
                {% set percent = 2.39 %}
            {% endif %}
        {% endif %}

        <div class="col-md-6">
          <h1>INVOICE</h1>
      
        </div>
        
        <div class="col-md-3">
           <address>
              <strong>iTec Designs<br></strong>
              PO Box 721<br>
              Stone Mountain, GA<br>
              30086, United States<br>
              T: 347-472-0066 
            </address>
        </div>
        
        
      </div>
      <div class="row info-section ">
          <div class="col-md-4 text-left">
            <small class="title-text">Billed To</small>
                <div>
      <strong>{{ client.name }}</strong><br>
        {% set email = client.email|split('/') %}
        {% set length = email|length %}
        {% if length >= 2 %}
            {% set length = length-1 %}
            <div>{{ email[0] }}</div>
            <div>{{ "and " ~ length ~ ' more email(s)'}}</div>
        {% else %}
            <div>{{ client.email|length > 30 ? client.email|slice(0, 30) ~ '...' : client.email }}</div>
        {% endif %}
        <div>Phone: {{ client.phone }}</div>
        {% set address = client.address|split(',') %}
        <div> {{ address[0] }} </div>   
        <div> {{ address[1:]|join(', ') }} </div>
    </div>
          </div>
           <div class="col-md-4  text-justify">
         <small class="title-text">Invoice Number</small><br/>
           <strong data-id="{{ result }}" id="inv_num">{{ result }}</strong>
             <br/>
              <small class="title-text">Invoice Month</small><br/>
           <strong>{{ now | date("F Y") }}</strong>
        </div>
           <div class="col-md-4 total">
        <small class="title-text">Invoice Total</small><br/>
             <h1 class="total-amt">${{ "%.2f" | format(amount + charges) }}</h1>
             <small class="title-text">Due on {{ now | date("m")+1 }}/15/{{ now | date("Y") }}</small>
            
        </div>
        </div>

     
      <div class="middle-part">
      
          <div class="table-responsive-sm">
              <table class="table table-striped">
                <thead>
                    <tr>
                        <th class="right color-timeper">Serial No.</th>
                        <th class="color-timeper">Order Name</th>
                        <th class="color-timeper">Date</th>
                        <th class="right color-timeper">Price</th>
                    </tr>
                </thead>

                <hr class="line">

                <tbody>
                    {% if designs.0 is defined %}
                        {% for design in designs %}
                        <tr>
                            <td class="right">{{ loop.index }}</td>
                            <td class="left strong">{{ design.name }}</td>
                            <td class="left">{{ design.date | date('dS F') }}</td>
                            <td class="right">${{ design.price }}</td>
                        </tr>
                        {% endfor %}
                    {% else %}
                        <tr>
                            <td class="right">1</td>
                            <td class="left strong">{{ designs.name }}</td>
                            <td class="left">{{ designs.date | date('dS F') }}</td>
                            <td class="right">${{ designs.price }}</td>
                        </tr>
                    {% endif %}
                </tbody>
              </table>
          </div>
    </div>
      
      <div class="bottom-part">
        <div class="row">
          <div class="col-md-7"></div>
          <div class="col-md-3 text-right color-timeper"><strong>Subtotal</strong></div>
          <div class="col-md-2">${{ "%.2f" | format(amount) }}</div>
        </div>
        
         <div class="row">
          <div class="col-md-7 text-right"> <div class="col-md-6" style="position:relative"> 
          <div id="watermark">Thank you!</div>
      </div></div>
          <div class="col-md-3 text-right color-timeper"><strong>{{ client.paym }} Charges ({{ percent }}%)</strong></div>
          <div class="col-md-2">${{ "%.2f"|format(charges) }}</div>
        </div>
        <div class="row">
          <div class="col-md-7"></div>
          <div class="col-md-3 text-right color-timeper"><strong>Total</strong></div>
          <div class="col-md-2">${{ "%.2f" | format(amount + charges) }}</div>
        </div>
      </div>
       <div class="row footer-section">
         <div class="col-md-6"><strong>Notes:</strong><br/>
        
         Please make sure to send us the mail by USPS.
          </div>

       

    </div>

    <script src="/doc/js/pdf-gen.js"></script>

  </body>
</html>
