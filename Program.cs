using System.Collections.Concurrent;

var builder = WebApplication.CreateBuilder(args);
var app = builder.Build();

app.UseDefaultFiles();
app.UseStaticFiles();

app.MapGet("/api/health", () => Results.Ok(new { status = "ok", tienda = "IntegraPapel" }));

app.MapGet("/api/products", (string? category, string? search) =>
{
    var products = StoreData.Products.AsEnumerable();

    if (!string.IsNullOrWhiteSpace(category) && category != "Todo")
    {
        products = products.Where(product =>
            product.Category.Equals(category, StringComparison.OrdinalIgnoreCase));
    }

    if (!string.IsNullOrWhiteSpace(search))
    {
        products = products.Where(product =>
            product.Name.Contains(search, StringComparison.OrdinalIgnoreCase) ||
            product.Description.Contains(search, StringComparison.OrdinalIgnoreCase));
    }

    return Results.Ok(products);
});

app.MapPost("/api/orders", (CreateOrderRequest request) =>
{
    if (string.IsNullOrWhiteSpace(request.CustomerName) ||
        string.IsNullOrWhiteSpace(request.Email) ||
        string.IsNullOrWhiteSpace(request.Address) ||
        request.Items is null ||
        request.Items.Count == 0)
    {
        return Results.BadRequest(new { message = "Completa tus datos y agrega por lo menos un producto." });
    }

    var orderItems = new List<OrderItem>();
    foreach (var item in request.Items)
    {
        var product = StoreData.Products.FirstOrDefault(product => product.Id == item.ProductId);
        if (product is null || item.Quantity < 1 || item.Quantity > 20)
        {
            return Results.BadRequest(new { message = "Revisa los productos y cantidades de tu pedido." });
        }

        orderItems.Add(new OrderItem(product.Id, product.Name, product.Price, item.Quantity));
    }

    var order = new StoreOrder(
        $"IP-{DateTime.UtcNow:yyyyMMdd}-{Random.Shared.Next(1000, 9999)}",
        request.CustomerName.Trim(),
        request.Email.Trim(),
        request.Address.Trim(),
        orderItems,
        orderItems.Sum(item => item.UnitPrice * item.Quantity),
        DateTime.UtcNow);

    StoreData.Orders.Enqueue(order);
    return Results.Created($"/api/orders/{order.Id}", order);
});

app.MapFallbackToFile("index.html");

app.Run();

record Product(int Id, string Name, string Description, string Category, decimal Price, string Image, string Badge);
record OrderItemRequest(int ProductId, int Quantity);
record CreateOrderRequest(string CustomerName, string Email, string Address, List<OrderItemRequest>? Items);
record OrderItem(int ProductId, string Name, decimal UnitPrice, int Quantity);
record StoreOrder(string Id, string CustomerName, string Email, string Address, List<OrderItem> Items, decimal Total, DateTime CreatedAt);

static class StoreData
{
    public static readonly ConcurrentQueue<StoreOrder> Orders = new();

    public static readonly IReadOnlyList<Product> Products =
    [
        new(1, "Cuaderno Floral", "100 hojas, rayas y una portada que alegra el día.", "Cuadernos", 185, "photo-1531346878377-a5be20888e57", "Favorito"),
        new(2, "Set de resaltadores pastel", "Seis colores suaves para organizar tus apuntes.", "Escritura", 245, "photo-1583485088034-697b5bc54ccd", "Nuevo"),
        new(3, "Planner Semanal", "Planifica tus clases, tareas y tus planes del finde.", "Organización", 325, "photo-1506784983877-45594efa4cbe", "Popular"),
        new(4, "Notas adhesivas coloridas", "Tu próximo recordatorio no se va a quedar pegao.", "Organización", 95, "photo-1517842645767-c639042777db", "Desde"),
        new(5, "Kit de lettering", "Marcadores y libreta para soltar la creatividad.", "Escritura", 410, "photo-1455390582262-044cdead277a", "Kit"),
        new(6, "Carpeta Arcoíris", "Guarda tus trabajos con estilo y sin doblarlos.", "Accesorios", 150, "photo-1453738773917-9c3eff1db985", "Favorito"),
        new(7, "Was h i tape", "Cinta decorativa para darle vida a tus proyectos.", "Accesorios", 120, "photo-1513364776144-60967b0f800f", "Nuevo"),
        new(8, "Libreta Minimal", "Tapa dura, papel crema y mucho espacio para ideas.", "Cuadernos", 280, "photo-1517971129774-8a2b38fa128e", "Clásico")
    ];
}
