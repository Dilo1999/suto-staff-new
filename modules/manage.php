<?php
if (!defined('direct')) {
    die('Sorry');
}
?>

<div class="large-4 columns">
    <h3>Enter New Products:</h3>

    <?php
    if (isset($_POST['submit'])) {
        $productName = $_POST['productName'];
        $Color = $_POST['Color'];
        $engineNumber = $_POST['engineNumber'];
        $frameNumber = $_POST['frameNumber'];
        $cashPrice = $_POST['cashPrice'];
        $max_discount = $_POST['max_discount'];
        $builtYear = $_POST['builtYear'];
        $Agent = $_POST['Agent'];

        if (empty($productName)) {
            echo "<div class='alert-box alert'>Please enter product name</div>";
        }
        if (empty($cashPrice)) {
            echo "<div class='alert-box alert->Please enter product cash price</div>";
        }

        if (empty($Agent)) {
            echo "<div class='alert-box alert'>Please select agent</div>";
        } else {
            try {
                $sql = "INSERT into products(name,color,sale_price,engine_no,frame_no,max_discount,built_year,agent_id)
		 		VALUES(:productName,:Color,:cashPrice,:engineNumber,:frameNumber,:max_discount,:builtYear,:Agent)";
                $q = $db->prepare($sql);
                $q->execute(
                    array(
                        ':productName' => $productName,
                        ':Color' => $Color,
                        ':cashPrice' => $cashPrice,
                        ':engineNumber' => $engineNumber,
                        ':frameNumber' => $frameNumber,
                        ':max_discount' => $max_discount,
                        ':builtYear' => $builtYear,
                        ':Agent' => $Agent
                    )
                );
            } catch (PDOException $e) {
                echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
            }
            echo "<div class='alert-box success'>" . $productName . " Has been Added</div>";
        }
    }
    ?>

    <form action="" method="post">

        <div class="large-6 panel columns">
            <label for="">Product Name:</label>
            <input type="text" name="productName" placeholder="Airblade Special">
        </div>
        <div class="large-6 panel columns">
            <label for="">Color:</label>
            <input type="text" name="Color" placeholder="Red-Black">
        </div>
        <div class="large-6 panel columns">
            <label for="">Engine Number:</label>
            <input type="text" name="engineNumber" placeholder="EKfkf922">
        </div>
        <div class="large-6 panel columns">
            <label for="">Chasis Number:</label>
            <input type="text" name="frameNumber" placeholder="HJJHHS">
        </div>

        <div class="large-6 panel callout columns">
            <label for="">Cash Price:</label>
            <input type="text" name="cashPrice" placeholder="75000">
        </div>
        <div class="large-6 panel callout columns">

            <label for="">Max Discount:</label>
            <input type="text" name="max_discount" placeholder="2000">
        </div>
        <label for="">Built Year:</label>
        <input type="text" name="builtYear" placeholder="2014">
        <label for="">Agent:</label>
        <select name="Agent">
            <option value="">Select</option>
            <?php
            $sql = "SELECT * FROM locations ORDER by id ASC";
            $q = $db->prepare($sql);
            $q->execute();
            $rows = $q->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                echo "<option value='" . $row['id'] . ">" . $row['name'] . "</option>";
            }
            ?>
        </select>

        <hr>

        <button type="submit" name="submit" class="button">Submit</button>
    </form>
</div>

<div class="large-8 columns">
    <h3>Manage Existing Products:</h3>

    <input type="text" id="productSearch" placeholder="search..">
    <a href="javascript:productSearch();" class="right button small alert">Search</a>

    <table class="large-12 columns">
        <thead>
            <tr>
                <td>Name:</td>
                <td>Engine Number:</td>
                <td>Chasis Number:</td>
                <td>Color:</td>
                <td>Status:</td>
                <td>Action:</td>
            </tr>
        </thead>
        <tbody>
            <?php $sql = "SELECT * FROM products ORDER by id DESC LIMIT 20";
            $q = $db->prepare($sql);
            $q->execute();
            $rows = $q->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                echo "<tr>";
                echo "<td>" . $row['name'] . "</td>";
                echo "<td>" . $row['engine_no'] . "</td>";
                echo "<td>" . $row['frame_no'] . "</td>";
                echo "<td>" . $row['color'] . "</td>";
                echo "<td></td>";

                echo "<td><a class='tiny button'>Edit</a> ";
                echo "<a class='tiny button info'>Delete</a></td>";
                echo "</tr>";
            }
            ?>


        </tbody>
    </table>
</div>

<script>
    function productEnter() {
        var productName = $("#productName").val();
        var Color = $("#Color").val();
        var engineNumber = $("#engineNumber").val();
        var frameNumber = $("#frameNumber").val();
        var cashPrice = $("#cashPrice").val();
        var max_discount = $("#max_discount").val();
        var builtYear = $("#builtYear").val();
        var Agent = $("#Agent").val();

        if (productName == '') {
            alert('Please enter product name');
            return false;
        }
        if (Color == '') {
            alert('Please enter product color');
            return false;
        }
        if (engineNumber == '') {
            alert('Please enter engine number');
            return false;
        }
        if (frameNumber == '') {
            alert('Please enter frame number');
            return false;
        }
        if (cashPrice == '') {
            alert('Please enter Cash Price');
            return false;
        }
        if (max_discount == '') {
            alert('Pleas enter max discount');
            return false;
        }
        if (builtYear == '') {
            alert('Please enter Built year');
            return false;
        }
        if (Agent == '') {
            alert('Please enter Agent');
            return false;
        } else {

            return true;

        }



    }

    function productSearch() {
        var id = $("#productSearch").val();
        if (productSearch == '') {
            alert('Please Enter Search term');
            return false;
        } else {
            $.get("<?php echo $siteurl; ?>api.php?type=extensive-search&id=null&term=" + id + "", function(data) {
                $("tbody").html(data);
            });
        }
    }
</script>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script>
    $("a.payments").colorbox();
</script>