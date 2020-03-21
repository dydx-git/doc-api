<html lang="en" dir="ltr">
  <head>
    <meta charset="utf-8">
  </head>

  <title>{{ client.name }} | {{ result }}</title>

  <link href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.1.2/css/bootstrap.min.css" rel="stylesheet" />
  <link href="/../doc/css/invoice/thread.css" rel="stylesheet">
  <script src="https://kendo.cdn.telerik.com/2017.1.118/js/jquery.min.js"></script>
  <script src="https://kendo.cdn.telerik.com/2017.1.118/js/kendo.all.min.js"></script>
  <script src="https://kendo.cdn.telerik.com/2019.2.514/js/pako_deflate.min.js"></script>

  {% if client.paym != 'Check' %}
      {% if client.paym == 'Transaction' %}
          {% set percent = 3.2 %}
      {% elseif client.paym == 'PayPal' %}
          {% set percent = 2.9 %}
      {% elseif client.paym == 'Credit Card' %}
          {% set percent = 2.39 %}
      {% endif %}
  {% endif %}

  <body>
    <div class="container" id="myCanvas">
      <div class="row invoice-top">
        <div class="col-md-4 text-left invoice-left">
          <span class="invoice-title" id="company" data-id="Thread"><img src="/doc/img/tt-logo.webp" alt="Company Logo" height="150px" style="padding-top: 50px"></span>
          <h3 class="invoice-title pb-5 dark-color"  id="clientId" data-id="{{ client.id }}">Monthly Invoice</h3>
          <!-- MINIMALIST INVOICE end -->

        </div> <!-- Invoice Header Left end -->

        <!-- Invoice Header Right -->
        <div class="col-md-4 col-sm-12 text-left" style="margin-top: 20px">
          <div class="from py-4 px-2">
          <h5 class="theme-color" id="isEmailingOn" data-id="{{ should_email }}">Thread Tapes</h5>
          <p class="darkest-color">PO Box 721</br>Stone Mountain, GA<br>
                                    30086, United States<br></p>
          <p class="darkest-color">T: 347-706-3039</p>
          <p class="darkest-color">threadtapes@gmail.com</p>
          </div>
        </div><!-- Invoice Header Right end-->

        <!-- Invoice Header Right -->
        <div class="col-md-4 col-sm-12 text-left" style="margin-top: 20px">
          <div class="from py-4 px-2">
          <h5 class="theme-color">Billed To:</h5>
          <p class="darkest-color">{{ client.name }}</p>
          {% set email = client.email|split('/') %}
          {% set length = email|length %}
          {% if length >= 2 %}
              {% set length = length-1 %}
              <div class="darkest-color">{{ email[0] }}</div>
              <div class="darkest-color">{{ "and " ~ length ~ ' more email(s)'}}</div>
          {% else %}
              <div class="darkest-color">{{ client.email|length > 30 ? client.email|slice(0, 30) ~ '...' : client.email }}</div>
          {% endif %}
          <div class="darkest-color">Phone: {{ client.phone }}</div>
          {% set address = client.address|split(',') %}
          <div class="darkest-color"> {{ address[0] }} </div>
          <div class="darkest-color"> {{ address[1:]|join(', ') }} </div>
          </div>
        </div><!-- Invoice Header Right end-->

        <!-- Number and Issued date of the invoice-->
          <div class="col-md-12">
            <div class="invoice-info">
              <p class="invoice-number d-inline darkest-color"  data-id="{{ result }}" id="inv_num">Invoice #<strong>{{ result }}</strong></p>
              <p class="invoice-date d-inline text-right darkest-color">Month of <strong>{{ now |date("F Y") }}</strong></p>
            </div>
            <div class="row invoice-summary ">
              <table class="table text-center">
                <thead>
                  <tr>
                    <th scope="col">Due Date:</th>
                    <th scope="col">Subtotal</th>
                    <th scope="col">{{ client.paym }} Charges ({{ percent }}%)</th>
                    <th scope="col">Total</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <th scope="row">{{ "now"|date(" F 15 Y") }}</th>
                    <td><span class="currency">$</span>{{ "%.2f" | format(amount) }} </td>
                    <td><span class="currency">$</span>{{ "%.2f"|format(charges) }} </td>
                    <td><span class="currency">$</span>{{ "%.2f" | format(amount + charges) }} </td>
                  </tr>
                </tbody>
              </table>

              <!-- Notes field -->
              <div class="notes px-2 py-1">
                <h5 class="note-title darkest-color">Summary & Notes</h5>
                <p>This invoice is billed from the first of {{ now |date("F Y") }} to the last date of the same month.
                  If you have a credit card on file with us, it'll be charged 10 days after issuing this invoice. Any complaints regarding the invoice will be fully honored at any time.<br><br>
                  <a href="https://www.threadtapes.com/pay-now.html">If you pay through PayPal or online then please visit this link.</a>
                </p>
              </div>
            </div>
          </div>

        <!-- Invoice Table-->
        <div class="col-12 pt-3">
          <table class="invoice table table-striped table-hover table-borderless">
            <thead class="thead thead-dark">
              <tr>
                <th scope="col">NO.</th>
                <th scope="col">Order Name</th>
                <th scope="col">Date</th>
                <th scope="col">Price</th>
              </tr>
            </thead>
            <tbody>
              {% if designs.0 is defined %}
                  {% for design in designs %}
                  <tr>
                      <td scope="row">{{ loop.index }}</td>
                      <td class="item">{{ design.name }}</td>
                      <td class="item">{{ design.date | date('dS F') }}</td>
                      <td>${{ design.price }}</td>
                  </tr>
                  {% endfor %}
              {% else %}
                  <tr>
                      <td scope="row">1</td>
                      <td class="item">{{ designs.name }}</td>
                      <td class="item">{{ designs.date | date('dS F') }}</td>
                      <td>${{ designs.price }}</td>
                  </tr>
              {% endif %}
            </tbody>
          </table>
        </div>

        <!-- Invoice assets and total -->
        <div class="col-md-6 offset-6">
          <table class="table table-borderless text-center">
            <tbody>
              <tr>
                <th scope="row">Subtotal</th>
                <td><span class="currency">$</span>{{ "%.2f" | format(amount) }}</td>
              </tr>
              <tr>
                <th scope="row">{{ client.paym }} Charges ({{ percent }}%)</th>
                <td><span class="currency">$</span>{{ "%.2f"|format(charges) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
    </div>
    <div class="row grand-total text-right pr-5 py-3">
      <div class="col-12">
        <h4 class="text-light d-inline mr-5">Total Amount: <span class="ml-5 pl-5"><span class="currency">$</span>{{ "%.2f" | format(amount + charges) }}</span></h4>
      </div>
    </div>
    <p class="text-center my-3"><em>Thank you for your business</em></p>
  </div>

  <script src="/doc/js/pdf-gen.js"></script>

  </body>
</html>
