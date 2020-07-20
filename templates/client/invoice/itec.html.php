<!DOCTYPE html>
<html>
  <head>
    <meta charset="utf-8">
    <!-- <title>{{ client.name }} | {{ result }} -->

    <link href="https://fonts.googleapis.com/css?family=Roboto:300,400" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.1.2/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://kendo.cdn.telerik.com/2017.1.118/js/jquery.min.js"></script>
    <script src="https://kendo.cdn.telerik.com/2017.1.118/js/kendo.all.min.js"></script>
    <script src="https://kendo.cdn.telerik.com/2019.2.514/js/pako_deflate.min.js"></script>
  </head>
  <body style="font: 'Roboto', sans-serif;">
    <br>
    <br>
    <div class="container" id="myCanvas">
      <div class="row iheader top-part" style="background-color: #270044; color: white; padding-top: 2%; min-height: 150px;">
        <div class="col-md-3" style="margin-top: 3%">
          <span id="company" data-id="iTec"><img src="/doc-api/img/itec-logo.webp" alt="Company Logo" height="50px"></span>
        </div>

        {% if client.paym != 'cc' %}
            {% if client.paym == 'tc' %}
                {% set percent = 3.2 %}
            {% elseif client.paym == 'pp' %}
                {% set percent = 2.9 %}
            {% elseif client.paym == 'cc' %}
                {% set percent = 2.39 %}
            {% endif %}
        {% endif %}

        <div class="col-md-6">
          <h1 id="clientId" data-id="{{ client.id }}" style="padding: 5% 20%; font: 500 3em/1.2 'Roboto', sans-serif;">INVOICE</h1>
      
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
      <div class="row info-section " style="padding: 6% 0;">
          <div class="col-md-4 text-left">
            <small class="title-text">Billed To</small>
                <div>
      <strong>{{ client.clientname }}</strong><br>
        {% set email = client.clientemail|split('/') %}
        {% set length = email|length %}
        {% if length >= 2 %}
            {% set length = length-1 %}
            <div>{{ email[0] }}</div>
            <div>{{ "and " ~ length ~ ' more email(s)'}}</div>
        {% else %}
            <div>{{ client.clientemail|length > 30 ? client.clientemail|slice(0, 30) ~ '...' : client.clientemail }}</div>
        {% endif %}
        <div>Phone: {{ client.phone }}</div>
        {% set address = client.clientaddress|split(',') %}
        <div> {{ address[0] }} </div>   
        <div> {{ address[1:]|join(', ') }} </div>
    </div>
          </div>
           <div class="col-md-4  text-justify">
         <small class="title-text">Invoice Number</small><br>
           <strong data-id="{{ result }}" id="inv_num">{{ result }}</strong>
             <br>
              <small class="title-text">Invoice Month</small><br>
           <strong>{{ now | date("F Y") }}</strong>
        </div>
           <div class="col-md-4 total">
        <small class="title-text">Invoice Total</small><br>
             <h1 class="total-amt" style="color: #270044;">${{ "%.2f" | format(amount + charges) }}</h1>
             <small class="title-text">Due on {{ now | date("m")+1 }}/15/{{ now | date("Y") }}</small>
            
        </div>
        </div>

     
      <div class="middle-part">
      
          <div class="table-responsive-sm">
              <table class="table table-striped">
                <thead>
                    <tr>
                        <th class="right color-timeper" style="color: #270044;">Serial No.</th>
                        <th class="color-timeper" style="color: #270044;">Order Name</th>
                        <th class="color-timeper" style="color: #270044;">Date</th>
                        <th class="right color-timeper" style="color: #270044;">Price</th>
                    </tr>
                </thead>

                <hr class="line" style="width: 100%; display: block; border: 0; border-top: 3px solid #270044;">

                <tbody>
                    {% if designs.0 is defined %}
                        {% for design in designs %}
                        <tr>
                            <td class="right">{{ loop.index }}</td>
                            <td class="left strong">{{ design.designname }}</td>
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
          <div class="col-md-3 text-right color-timeper" style="color: #270044;"><strong>Subtotal</strong></div>
          <div class="col-md-2">${{ "%.2f" | format(amount) }}</div>
        </div>
        
         <div class="row">
          <div class="col-md-7 text-right"> <div class="col-md-6" style="position:relative"> 
          <div id="watermark" style="position: absolute; opacity: 0.5; left: 2px; z-index: 101; color: #aaa; font-size: 2em; width: 100%;">Thank you!</div>
      </div></div>
          <div class="col-md-3 text-right color-timeper" style="color: #270044;"><strong>{{ client.paym }} Charges ({{ percent }}%)</strong></div>
          <div class="col-md-2">${{ "%.2f"|format(charges) }}</div>
        </div>
        <div class="row">
          <div class="col-md-7"></div>
          <div class="col-md-3 text-right color-timeper" style="color: #270044;"><strong>Total</strong></div>
          <div class="col-md-2">${{ "%.2f" | format(amount + charges) }}</div>
        </div>
      </div>
      <p id="isEmailingOn" data-id="{{ should_email }}"></p>
    <script src="/doc-api/js/pdf-gen.js"></script>

  </div></body>
</html>
