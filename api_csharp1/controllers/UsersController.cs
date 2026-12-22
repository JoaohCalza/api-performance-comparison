using Microsoft.AspNetCore.Identity;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;
using UsersApi.Models;
using UsersApi.Data;

[ApiController]
[Route("api/[controller]")]
public class UsersController : ControllerBase
{
    private static readonly PasswordHasher<User> Hasher = new();
    private readonly AppDbContext _context;

    public UsersController(AppDbContext context)
    {
        _context = context;
    }

    // GET api/users
    [HttpGet]
    public async Task<ActionResult<IEnumerable<UserOutput>>> GetUsers()
    {
        var users = await _context.Users.AsNoTracking().OrderBy(u => u.Id).ToListAsync();

        return users.Select(UserOutput.From).ToList();
    }

    // GET api/users/{id}
    [HttpGet("{id}")]
    public async Task<ActionResult<UserOutput>> GetUser(int id)
    {
        var user = await _context.Users.FindAsync(id);

        if (user == null) return NotFound();

        return UserOutput.From(user);
    }

    // POST api/users
    [HttpPost]
    public async Task<ActionResult<UserOutput>> CreateUser(UserInput input)
    {
        var user = new User { Name = input.Name, Email = input.Email, UserName = input.UserName };
        user.Password = Hasher.HashPassword(user, input.Password);

        _context.Users.Add(user);
        await _context.SaveChangesAsync();

        return CreatedAtAction(nameof(GetUser), new { id = user.Id }, UserOutput.From(user));
    }

    // PUT api/users/{id}
    [HttpPut("{id}")]
    public async Task<IActionResult> UpdateUser(int id, UserInput input)
    {
        var user = await _context.Users.FindAsync(id);
        if (user == null) return NotFound();

        // Atualiza só os campos que podem mudar
        user.Name = input.Name;
        user.Email = input.Email;
        user.UserName = input.UserName;
        user.Password = Hasher.HashPassword(user, input.Password);

        await _context.SaveChangesAsync();

        return Ok(UserOutput.From(user));
    }

    // DELETE api/users/{id}
    [HttpDelete("{id}")]
    public async Task<IActionResult> DeleteUser(int id)
    {
        var user = await _context.Users.FindAsync(id);

        if (user == null) return NotFound();

        _context.Users.Remove(user);
        await _context.SaveChangesAsync();

        return NoContent();
    }
}
