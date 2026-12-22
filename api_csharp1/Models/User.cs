using System.ComponentModel.DataAnnotations;
using System.Text.Json.Serialization;

namespace UsersApi.Models
{
    public class User
    {
        public int Id { get; set; }
        public string Name { get; set; } = string.Empty;
        public string Email { get; set; } = string.Empty;
        public string UserName { get; set; } = string.Empty;
        public string Password { get; set; } = string.Empty;
    }

    // Dados recebidos no POST e no PUT
    public class UserInput
    {
        [Required]
        public string Name { get; set; } = string.Empty;

        [Required, EmailAddress]
        public string Email { get; set; } = string.Empty;

        [Required, JsonPropertyName("user")]
        public string UserName { get; set; } = string.Empty;

        [Required]
        public string Password { get; set; } = string.Empty;
    }

    // Dados devolvidos pela API (sem a senha)
    public record UserOutput(
        int Id,
        string Name,
        string Email,
        [property: JsonPropertyName("user")] string UserName)
    {
        public static UserOutput From(User user) => new(user.Id, user.Name, user.Email, user.UserName);
    }
}
