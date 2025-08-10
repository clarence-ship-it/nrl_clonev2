
let allTrendingItems = [];
let currentMainIndex = 0;
    function openModal() {
  document.getElementById("newsModal").style.display = "flex";

  const now = new Date();
  const localISOTime = now.toISOString().slice(0, 16); // "YYYY-MM-DDTHH:MM"
  document.getElementById("newsDateTime").value = localISOTime;
}
    function closeModal() {
      document.getElementById("newsModal").style.display = "none";
    }

    window.onclick = function(event) {
      const modal = document.getElementById("newsModal");
      if (event.target === modal) {
        closeModal();
      }
    }
async function loadAdminNews() {
  try {
    const res = await fetch("get_news.php");
    const newsList = await res.json();
    const adminNewsGrid = document.getElementById("adminNewsGrid");
    adminNewsGrid.innerHTML = '';

    newsList.forEach(item => {
      const card = document.createElement("div");
      card.className = "tab-card";
      card.innerHTML = `
  <img src="${item.image}" alt="News Image">
  <div class="tab-card-content">
    <span class="category">NEWS</span>
    <h4>${item.title}</h4>
    <p style="font-size: 13px;">${item.content.slice(0, 80)}...</p>
    <a href="${item.link}" target="_blank" style="color: #4da3ff;">View Article</a><br>
    <time>${item.date_uploaded}</time>
  </div>
  <div class="edit-btn" onclick="editNews(${item.id})">Edit</div>
  <div class="delete-btn" onclick="deleteNews(${item.id})">Delete</div>
`;

      adminNewsGrid.appendChild(card);
    });
  } catch (err) {
    console.error("Failed to load admin news:", err);
  }
}
// Load news when page opens
window.onload = loadAdminNews;

  function openMatchModal() {
  document.getElementById("matchModal").style.display = "flex";

  const now = new Date();
  const localISOTime = now.toISOString().slice(0, 16); // "YYYY-MM-DDTHH:MM"
  const scheduleInput = document.querySelector('#matchModal input[name="schedule"]');
  if (scheduleInput) scheduleInput.value = localISOTime;
}


  function closeMatchModal() {
    document.getElementById("matchModal").style.display = "none";
  }

  window.onclick = function(event) {
    const modal = document.getElementById("matchModal");
    if (event.target === modal) {
      closeMatchModal();
    }
  }


async function loadAdminMatches() {
  try {
    const res = await fetch("get_matches.php");

    // Check if the response is valid JSON
    const matchList = await res.json();

    const matchContainer = document.getElementById("matchTimelineContainer");
    matchContainer.innerHTML = '';  // Clear the container

    if (Array.isArray(matchList)) {
      matchList.forEach(match => {
        const card = document.createElement("div");
        card.className = "match-card";
card.innerHTML = `
  <div class="match-box">
    <div class="match-header">
      <img src="${match.division_logo}" class="division-logo" alt="Division Logo">
      <h4>${match.division_name}</h4>
    </div>
    <div class="match-content">
      <div class="team">
        <img src="${match.team_a_logo}" alt="${match.team_a}" class="team-logo">
        <span class="team-name">${match.team_a}</span>
      </div>
      <div class="divider-slant"></div>
      <div class="match-time">
        <span>${new Date(match.schedule).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</span>
        <span>${new Date(match.schedule).toLocaleDateString()}</span>
      </div>
      <div class="divider-slant right"></div>
      <div class="team">
        <img src="${match.team_b_logo}" alt="${match.team_b}" class="team-logo">
        <span class="team-name">${match.team_b}</span>
      </div>
    </div>
    <div class="match-footer">
  <button class="highlight-btn" onclick="event.stopPropagation(); window.open('${match.match_link}', '_blank')">Highlight</button>
</div>


  </div>
`;


        card.addEventListener("click", () => openEditMatchModal(match));
        matchContainer.appendChild(card);
      });
    } else {
      console.error("Unexpected response format", matchList);
    }
  } catch (err) {
    console.error("Failed to load admin matches:", err);
  }
}


// Call this with the existing loadAdminNews
window.onload = () => {
  loadAdminNews();
  loadAdminMatches();
   loadVideos();
    loadTrending(); 
};

function scrollTimeline(direction) {
  const container = document.getElementById("matchTimelineContainer");
  const scrollAmount = 400; // adjust as needed
  container.scrollLeft += direction * scrollAmount;
}



  function openVideoModal() {
  document.getElementById("videoModal").style.display = "flex";
  document.getElementById("videoPreview").innerHTML = '';

  const now = new Date();
  const localISOTime = now.toISOString().slice(0, 16); // "YYYY-MM-DDTHH:MM"
  document.getElementById("videoDateTime").value = localISOTime;
}


  function closeVideoModal() {
    document.getElementById("videoModal").style.display = "none";
    document.getElementById("videoPreview").innerHTML = '';
  }

  function extractYouTubeID(url) {
    const regExp = /(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|v\/))([\w-]{11})/;
    const match = url.match(regExp);
    return match && match[1] ? match[1] : null;
  }

  async function addYoutubeVideo() {
  const url = document.getElementById("youtubeUrl").value;
  const date_uploaded = document.getElementById("videoDateTime").value;
  const videoId = extractYouTubeID(url);

  if (!videoId) {
    alert("Invalid YouTube URL");
    return;
  }

  const res = await fetch('add_video.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `youtube_url=${encodeURIComponent(url)}&date_uploaded=${encodeURIComponent(date_uploaded)}`
  });

  const result = await res.json();
  if (result.success) {
    alert("Video saved successfully!");
    closeVideoModal();

    // Embed the YouTube video with autoplay and mute enabled
    const iframe = document.createElement('iframe');
    iframe.width = "300";
    iframe.height = "170";
    iframe.src = `https://www.youtube.com/embed/${videoId}?autoplay=1`;
    iframe.frameBorder = "0";
    iframe.allowFullscreen = true;

    // Explicitly allow autoplay
    iframe.allow = "autoplay";

    // Add event listener to ensure it's user-triggered
    iframe.addEventListener("load", function() {
      iframe.contentWindow.postMessage('{"event":"command","func":"playVideo","args":""}', '*');
    });

    // Display the iframe
    document.getElementById("videoPreview").innerHTML = ''; // Clear the preview container
    document.getElementById("videoPreview").appendChild(iframe); // Append the new iframe
  } else {
    alert("Failed to save video.");
  }
}


async function loadVideos() {
  try {
    const res = await fetch("get_videos.php");
    const videos = await res.json();
    const container = document.getElementById("videoCarousel");
    container.innerHTML = '';

    videos.forEach((video, index) => {
      const videoId = video.youtube_url.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|v\/))([\w-]{11})/);
      if (videoId && videoId[1]) {
        const wrapper = document.createElement("div");
        wrapper.className = "video-card";
        wrapper.setAttribute("data-video-id", video.id); // Add unique identifier
        wrapper.innerHTML = `
          <iframe width="300" height="170" src="https://www.youtube.com/embed/${videoId[1]}" frameborder="0" allowfullscreen></iframe>
          <h4>${video.title || 'Untitled Video'}</h4>
          <p style="font-size: 14px;">${video.description || 'No description available'}</p>
          <time style="font-size: 12px; color: #666;">${formatTimeAgo(video.date_uploaded)}</time>
          
          <!-- Edit and Delete buttons with unique IDs -->
          <div class="video-edit-btn" data-video-id="${video.id}" onclick="editVideo(${video.id})">Edit</div>
          <div class="video-delete-btn" data-video-id="${video.id}" onclick="deleteVideo(${video.id})">Delete</div>
        `;
        container.appendChild(wrapper);
      }
    });
    
  } catch (err) {
    console.error("Failed to load videos:", err);
  }
}




// Enhanced trending modal functions


function isYouTubeURL(url) {
  return /(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|v\/))/.test(url);
}

function extractYouTubeID(url) {
  const regExp = /(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|v\/))([\w-]{11})/;
  const match = url.match(regExp);
  return match && match[1] ? match[1] : null;
}

function openTrendingModal() {
  document.getElementById("trendingModal").style.display = "flex";
  const now = new Date();
  const localISOTime = now.toISOString().slice(0, 16);
  document.getElementById("trendingDateTime").value = localISOTime;
}

function closeTrendingModal() {
  document.getElementById("trendingModal").style.display = "none";
  document.getElementById("trendingForm").reset();
  document.getElementById("youtubePreview").innerHTML = '';
  resetFormRequirements();
}

function adjustFormRequirements(isYouTube) {
  const titleInput = document.getElementById('trendingTitle');
  const imageInput = document.getElementById('trendingImage');
  const descriptionInput = document.getElementById('trendingDescription');
  
  if (isYouTube) {
    titleInput.removeAttribute('required');
    imageInput.removeAttribute('required');
    descriptionInput.removeAttribute('required');
    
    titleInput.placeholder = "Auto-filled from YouTube (you can override)";
    descriptionInput.placeholder = "Auto-filled from YouTube (you can override)";
    
    const helpText = document.getElementById('youtube-help') || document.createElement('small');
    helpText.id = 'youtube-help';
    helpText.style.color = '#0066cc';
    helpText.innerHTML = '✓ YouTube detected - Title, description, and thumbnail will be automatically fetched!';
    imageInput.parentNode.insertBefore(helpText, imageInput.nextSibling);
    
  } else {
    titleInput.setAttribute('required', 'required');
    imageInput.setAttribute('required', 'required');
    descriptionInput.setAttribute('required', 'required');
    
    titleInput.placeholder = "Enter news title";
    descriptionInput.placeholder = "Enter news description";
    
    const helpText = document.getElementById('youtube-help');
    if (helpText) helpText.remove();
  }
}

function resetFormRequirements() {
  const titleInput = document.getElementById('trendingTitle');
  const imageInput = document.getElementById('trendingImage');
  const descriptionInput = document.getElementById('trendingDescription');
  
  titleInput.setAttribute('required', 'required');
  imageInput.setAttribute('required', 'required');
  descriptionInput.setAttribute('required', 'required');
  
  titleInput.placeholder = "Enter news title";
  descriptionInput.placeholder = "Enter news description";
  
  const helpText = document.getElementById('youtube-help');
  if (helpText) helpText.remove();
}

// SINGLE EVENT LISTENER - This replaces both duplicate listeners
document.addEventListener('DOMContentLoaded', function() {
  const linkInput = document.getElementById('trendingLink');
  const titleInput = document.getElementById('trendingTitle');
  
  // URL input handling
  if (linkInput) {
    linkInput.addEventListener('input', function() {
      const url = this.value.trim();
      
      if (url === '') {
        document.getElementById("youtubePreview").innerHTML = '';
        resetFormRequirements();
        return;
      }
      
      if (isYouTubeURL(url)) {
        adjustFormRequirements(true);
      } else {
        adjustFormRequirements(false);
        document.getElementById("youtubePreview").innerHTML = '';
      }
    });
    
    linkInput.addEventListener('blur', async function() {
      const url = this.value.trim();
      
      if (isYouTubeURL(url)) {
        const videoId = extractYouTubeID(url);
        
        if (videoId) {
          try {
            document.getElementById("youtubePreview").innerHTML = '<p style="color: #0066cc;">🔄 Loading YouTube data...</p>';
            
            const oEmbedUrl = `https://www.youtube.com/oembed?url=${encodeURIComponent(url)}&format=json`;
            const response = await fetch(oEmbedUrl);
            
            if (response.ok) {
              const data = await response.json();
              
              document.getElementById("youtubePreview").innerHTML = `
                <div style="border: 1px solid #0066cc; padding: 15px; border-radius: 8px; background: #f0f8ff;">
                  <h4 style="margin-top: 0; color: #0066cc;">✓ YouTube Video Detected</h4>
                  <div style="display: flex; gap: 15px; align-items: center;">
                    <img src="${data.thumbnail_url}" alt="Thumbnail" style="width: 120px; height: 90px; object-fit: cover; border-radius: 4px;">
                    <div>
                      <p><strong>Title:</strong> ${data.title}</p>
                      <p><strong>Channel:</strong> ${data.author_name}</p>
                      <p style="font-size: 12px; color: #666; margin-top: 10px;">
                        ℹ️ Title, description, and thumbnail will be automatically used.<br>
                        You can still override them manually if needed.
                      </p>
                    </div>
                  </div>
                </div>
              `;
              
              if (!titleInput.value) {
                titleInput.value = data.title;
              }
              
            } else {
              document.getElementById("youtubePreview").innerHTML = `
                <div style="padding: 10px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 4px;">
                  <p style="color: #856404; margin: 0;">⚠️ Could not load YouTube preview, but video will still be processed automatically.</p>
                </div>
              `;
            }
          } catch (error) {
            console.error('Error fetching YouTube data:', error);
            document.getElementById("youtubePreview").innerHTML = `
              <div style="padding: 10px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 4px;">
                <p style="color: #856404; margin: 0;">⚠️ Could not load YouTube preview, but video will still be processed automatically.</p>
              </div>
            `;
          }
        }
      }
    });
  }
  
  // SINGLE FORM SUBMISSION HANDLER
  const trendingForm = document.getElementById("trendingForm");
  if (trendingForm) {
    trendingForm.addEventListener("submit", async function(e) {
      e.preventDefault();
      
      const form = e.target;
      const formData = new FormData(form);
      const url = formData.get('link');
      const isYouTube = isYouTubeURL(url);
      
      // Smart validation based on content type
      if (!isYouTube) {
        const title = formData.get('title');
        const description = formData.get('description');
        const image = formData.get('image');
        
        if (!title || !description || !image.name) {
          alert('For non-YouTube URLs, please fill in all fields (title, description, and upload an image).');
          return;
        }
      }

      // Show appropriate loading message
      const submitBtn = form.querySelector('button[type="submit"]');
      const originalText = submitBtn.textContent;
      submitBtn.textContent = isYouTube ? 'Processing YouTube Video...' : 'Posting News...';
      submitBtn.disabled = true;

      try {
        const res = await fetch("add_trending.php", {
          method: "POST",
          body: formData,
        });

        const result = await res.json();
        if (result.success) {
          // Show appropriate success message based on content type
          const successMessage = isYouTube 
            ? "YouTube video posted successfully!" 
            : "Trending news posted successfully!";
          
          alert(successMessage);
          closeTrendingModal();
          loadTrending();
        } else {
          alert("Error: " + (result.error || "Failed to post."));
        }
      } catch (error) {
        console.error('Error posting content:', error);
        alert("Network error. Please try again.");
      } finally {
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
      }
    });
  }
});
document.getElementById("editTrendingLink").addEventListener("blur", async function () {
  const url = this.value.trim();
  const isYouTube = isYouTubeURL(url);
  const titleInput = document.getElementById("editTrendingTitle");
  const descInput = document.getElementById("editTrendingDescription");

  if (isYouTube) {
    try {
      const oEmbedUrl = `https://www.youtube.com/oembed?url=${encodeURIComponent(url)}&format=json`;
      const response = await fetch(oEmbedUrl);
      if (response.ok) {
        const data = await response.json();
        titleInput.value = data.title;
        descInput.value = "Video by " + data.author_name;
        titleInput.setAttribute("readonly", true);
        descInput.setAttribute("readonly", true);
        titleInput.style.backgroundColor = "#eee";
        descInput.style.backgroundColor = "#eee";
      }
    } catch (err) {
      console.warn("YouTube auto-fill failed", err);
    }
  } else {
    titleInput.removeAttribute("readonly");
    descInput.removeAttribute("readonly");
    titleInput.style.backgroundColor = "";
    descInput.style.backgroundColor = "";
  }
});

// Modified loadTrending function with YouTube autoplay support
async function loadTrending() {
  try {
    const res = await fetch("get_trending.php");
    const trendingList = await res.json();

    trendingList.sort((a, b) => new Date(b.date_uploaded) - new Date(a.date_uploaded));

    allTrendingItems = trendingList;
    currentMainIndex = 0;

    renderTrendingItems();
  } catch (err) {
    console.error("Failed to load trending items:", err);
  }
}

// Enhanced CSS for video containers

// Add the styles to the document head

const videoStyles = `
  <style>
    .video-card iframe {
      border-radius: 10px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    }
    .video-overlay {
      position: absolute;
      bottom: 0;
      left: 0;
      background: linear-gradient(to top, rgba(0,0,0,0.7), transparent);
      color: white;
      padding: 10px;
      width: 100%;
    }
  </style>
`;
document.head.insertAdjacentHTML('beforeend', videoStyles);
// Optional: Function to handle video interactions
function handleVideoClick(videoId, element) {
  // Open video in new tab or handle custom video player logic
  window.open(`https://www.youtube.com/watch?v=${videoId}`, '_blank');
}

// Enhanced utility function to detect YouTube URLs (if not already present)
function isYouTubeURL(url) {
  return /(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|v\/))/.test(url);
}

// Enhanced utility function to extract YouTube video ID (if not already present)
function extractYouTubeID(url) {
  const regExp = /(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|v\/))([\w-]{11})/;
  const match = url.match(regExp);
  return match && match[1] ? match[1] : null;
}
 
function formatTimeAgo(dateString) {
  const date = new Date(dateString);
  const now = new Date();
  const diff = Math.floor((now - date) / 1000); // seconds

  if (diff < 60) return `${diff} sec ago`;
  if (diff < 3600) return `${Math.floor(diff / 60)} min ago`;
  if (diff < 86400) return `${Math.floor(diff / 3600)} hr ago`;
  return `${Math.floor(diff / 86400)} day(s) ago`;
}



// Replace your existing createMainTrendingItem and createSideTrendingItem functions with these updated versions

function createMainTrendingItem(item, index) {
  const feedItem = document.createElement("div");
  feedItem.className = "feed-item";
  feedItem.dataset.index = index;

  const isYouTube = item.link.includes("youtube.com") || item.link.includes("youtu.be");
  if (isYouTube) {
    const videoId = extractYouTubeID(item.link);
    feedItem.innerHTML = `
      <iframe 
        src="https://www.youtube.com/embed/${videoId}?autoplay=1&loop=1&playlist=${videoId}&controls=1" 
        style="width:100%; height:100%; border:none; position:absolute; top:0; left:0;" 
        allowfullscreen allow="autoplay">
      </iframe>
      <div class="video-overlay">
        <div class="info">
          
          <h4>${item.title}</h4>
          <p>${item.description.slice(0, 100)}...</p>
          <time>${formatTimeAgo(item.date_uploaded)}</time>
        </div>
      </div>
      <!-- Edit and Delete buttons for main trending item -->
      <div class="edit-btn" onclick="editTrendingNews(${item.id})">Edit</div>
      <div class="delete-btn" onclick="deleteTrendingNews(${item.id})">Delete</div>
    `;
  } else {
    feedItem.style.backgroundImage = `url('${item.image}')`;
    feedItem.innerHTML = `
      <div class="info">
        
        <h4>${item.title}</h4>
        <p>${item.description.slice(0, 100)}...</p>
        <time>${formatTimeAgo(item.date_uploaded)}</time>
      </div>
      <!-- Edit and Delete buttons for main trending item -->
      <div class="edit-btn" onclick="editTrendingNews(${item.id})">Edit</div>
      <div class="delete-btn" onclick="deleteTrendingNews(${item.id})">Delete</div>
    `;
  }

  return feedItem;
}

function createSideTrendingItem(item, index) {
  const feedItem = document.createElement("div");
  feedItem.className = "feed-item";
  feedItem.dataset.index = index;
  feedItem.style.cursor = "pointer";

  const isYouTube = item.link.includes("youtube.com") || item.link.includes("youtu.be");
  feedItem.innerHTML = isYouTube
    ? `
      <img src="https://img.youtube.com/vi/${extractYouTubeID(item.link)}/mqdefault.jpg" />
      <div class="info">
        
        <h4>${item.title}</h4>
        <p>${item.description.slice(0, 60)}...</p>
        <time>${formatTimeAgo(item.date_uploaded)}</time>
      </div>
      <!-- Edit and Delete buttons for side trending items -->
      <div class="edit-btn" onclick="editTrendingNews(${item.id})">Edit</div>
      <div class="delete-btn" onclick="deleteTrendingNews(${item.id})">Delete</div>
    `
    : `
      <img src="${item.image}" />
      <div class="info">

        <h4>${item.title}</h4>
        <p>${item.description.slice(0, 60)}...</p>
        <time>${formatTimeAgo(item.date_uploaded)}</time>
      </div>
      <!-- Edit and Delete buttons for side trending items -->
      <div class="edit-btn" onclick="editTrendingNews(${item.id})">Edit</div>
      <div class="delete-btn" onclick="deleteTrendingNews(${item.id})">Delete</div>
    `;

  // Add click event for swapping, but prevent it when clicking edit/delete buttons
  feedItem.addEventListener("click", (e) => {
    // Don't swap if clicking on edit or delete buttons
    if (e.target.classList.contains('edit-btn') || e.target.classList.contains('delete-btn')) {
      e.stopPropagation();
      return;
    }
    swapTrendingItems(parseInt(feedItem.dataset.index));
  });

  return feedItem;
}

// Also, fix your deleteTrendingNews function - it had a parameter issue
function deleteTrendingNews(id) {
  if (!id) {
    // If called from the edit modal, get the ID from there
    id = document.getElementById("editTrendingId").value;
  }

  if (!confirm("Are you sure you want to delete this trending news item?")) return;

  fetch('delete_trending.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: `id=${encodeURIComponent(id)}`
  })
  .then(response => response.json())
  .then(result => {
    console.log("Delete response:", result);
    if (result.success) {
      alert("Trending news deleted successfully.");
      closeEditTrendingModal();
      loadTrending(); // Refresh the trending section
    } else {
      alert("Failed to delete news.\n" + (result.error || "Unknown error"));
    }
  })
  .catch(err => {
    console.error("Error deleting trending news:", err);
    alert("Request error.");
  });
}

function swapTrendingItems(clickedIndex) {
  if (clickedIndex === currentMainIndex) return;
  currentMainIndex = clickedIndex;
  renderTrendingItems();
}

function renderTrendingItems() {
  const mainContainer = document.getElementById("latestTrending");
  const sideContainer = document.getElementById("previousTrending");
  mainContainer.innerHTML = '';
  sideContainer.innerHTML = '';

  if (!allTrendingItems.length) return;

  const mainItem = createMainTrendingItem(allTrendingItems[currentMainIndex], currentMainIndex);
  mainContainer.appendChild(mainItem);

  allTrendingItems.forEach((item, index) => {
    if (index !== currentMainIndex) {
      const sideItem = createSideTrendingItem(item, index);
      sideContainer.appendChild(sideItem);
    }
  });
}

document.addEventListener("DOMContentLoaded", () => {
  const newsForm = document.getElementById("newsForm");
  if (newsForm) {
    newsForm.addEventListener("submit", async function(e) {
      e.preventDefault(); // ← prevent default behavior
      const form = e.target;
      const formData = new FormData(form);

      try {
        const res = await fetch("add_news.php", {
          method: "POST",
          body: formData,
        });

        const result = await res.json();
        if (result.success) {
          alert("News posted successfully!");
          closeModal();
          loadAdminNews();
        } else {
          alert("Error: " + (result.error || "Failed to post news."));
        }
      } catch (err) {
        console.error("News submission failed", err);
        alert("Network error. Check console.");
      }
    });
  }
});


  function openEditMatchModal(match) {
  console.log("Editing Match ID:", match.id);  // Log the match object to confirm it's correct

  document.getElementById("editMatchModal").style.display = "flex";
  document.getElementById("editMatchId").value = match.id;
  document.getElementById("editTeamA").value = match.team_a;
  document.getElementById("editTeamB").value = match.team_b;
  document.getElementById("editSchedule").value = new Date(match.schedule).toISOString().slice(0, 16);
  document.getElementById("editMatchLink").value = match.match_link || '';  // Handle missing link case
}


function closeEditMatchModal() {
  document.getElementById("editMatchModal").style.display = "none";
}


// Submit handler
document.getElementById("editMatchForm").addEventListener("submit", async function(e) {
  e.preventDefault();

  // ✅ Debug: Log the match ID being submitted
  console.log("Form Match ID:", document.getElementById("editMatchId").value);

  const formData = new FormData(e.target);

  const res = await fetch("update_match.php", {
    method: "POST",
    body: formData,
  });

  const result = await res.json();
  if (result.success) {
    alert("Match updated!");
    closeEditMatchModal();
    loadAdminMatches();
  } else {
    alert("Update failed: " + (result.error || "Unknown error"));
  }
});


async function deleteMatch() {
  const matchId = document.getElementById("editMatchId").value;
  console.log("Deleting match with ID:", matchId); // 👈 see if ID exists

  if (!confirm("Are you sure you want to delete this match?")) return;

  const res = await fetch("delete_match.php", {
    method: "POST",
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `match_id=${encodeURIComponent(matchId)}`
  });

  const result = await res.json();
  console.log("Delete response:", result); // 👈 shows server result

  if (result.success) {
    alert("Match deleted.");
    closeEditMatchModal();
    loadAdminMatches();
  } else {
    alert("Delete failed: " + (result.error || "Unknown error"));
  }
}


// Open the Edit Modal with pre-filled data
function editTrendingNews(newsId) {
  fetch(`get_trending.php?id=${newsId}`)
    .then(response => response.json())
    .then(async (data) => {
      const item = Array.isArray(data) ? data[0] : data;

      if (!item) {
        alert("News item not found");
        return;
      }

      const titleInput = document.getElementById("editTrendingTitle");
      const linkInput = document.getElementById("editTrendingLink");
      const descInput = document.getElementById("editTrendingDescription");

      // Fill fields
      document.getElementById("editTrendingId").value = item.id || '';
      titleInput.value = item.title || '';
      linkInput.value = item.link || '';
      descInput.value = item.description || '';
      document.getElementById("editTrendingModal").style.display = "flex";

      // Check if it's a YouTube link
      const isYouTube = isYouTubeURL(item.link);

      if (isYouTube) {
        try {
          const oEmbedUrl = `https://www.youtube.com/oembed?url=${encodeURIComponent(item.link)}&format=json`;
          const response = await fetch(oEmbedUrl);

          if (response.ok) {
            const data = await response.json();
            titleInput.value = data.title;
            descInput.value = "Video by " + data.author_name;

            // Disable fields
            titleInput.setAttribute("readonly", true);
            descInput.setAttribute("readonly", true);
            titleInput.style.backgroundColor = "#eee";
            descInput.style.backgroundColor = "#eee";
          }
        } catch (err) {
          console.warn("Could not fetch YouTube meta:", err);
        }
      } else {
        // Make fields editable
        titleInput.removeAttribute("readonly");
        descInput.removeAttribute("readonly");
        titleInput.style.backgroundColor = "";
        descInput.style.backgroundColor = "";
      }
    })
    .catch(err => {
      console.error("Error loading trending news data:", err);
      alert("Error loading data.");
    });
}


// Close the Edit Modal
function deleteTrendingNews(id) {
  if (!confirm("Are you sure you want to delete this trending news item?")) return;

  fetch('delete_trending.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: `id=${encodeURIComponent(id)}`
  })
  .then(response => response.json())
  .then(result => {
    console.log("Delete response:", result); // 👈 LOG IT
    if (result.success) {
      alert("Trending news deleted successfully.");
      closeEditTrendingModal();
      loadTrending();
    } else {
      alert("Failed to delete news.\n" + (result.error || "Unknown error"));
    }
  })
  .catch(err => {
    console.error("Error deleting trending news:", err);
    alert("Request error.");
  });
}

// Handle the form submission for editing trending news
document.getElementById("editTrendingForm").addEventListener("submit", async function (e) {
  e.preventDefault();

  const formData = new FormData(e.target);

  // Send the data to the server for updating the trending news item
  const res = await fetch("update_trending.php", {
    method: "POST",
    body: formData,
  });

  const result = await res.json();
  if (result.success) {
    alert("Trending news updated successfully!");
    closeEditTrendingModal();
    loadTrending(); // Refresh the trending section
  } else {
    alert("Failed to update news.");
  }
});


function editNews(newsId) {
  fetch(`get_news.php?id=${newsId}`)
    .then(res => res.json())
    .then(data => {
      const item = Array.isArray(data) ? data[0] : data;
      if (!item) return alert("News not found.");

      document.getElementById("editNewsId").value = item.id;
      document.getElementById("editNewsTitle").value = item.title;
      document.getElementById("editNewsLink").value = item.link;
      document.getElementById("editNewsContent").value = item.content;
      document.getElementById("editNewsModal").style.display = "block";
    })
    .catch(err => {
      console.error("Failed to load news data", err);
      alert("Error loading data.");
    });
}

function closeEditNewsModal() {
  document.getElementById("editNewsModal").style.display = "none";
}

document.getElementById("editNewsForm").addEventListener("submit", async function (e) {
  e.preventDefault();

  const formData = new FormData(e.target);

  const res = await fetch("update_news.php", {
    method: "POST",
    body: formData
  });

  const result = await res.json();
  if (result.success) {
    alert("News updated successfully!");
    closeEditNewsModal();
    loadAdminNews();
  } else {
    alert("Failed to update news.");
  }
});

async function deleteNews(newsId) {
  // If not passed directly, fall back to edit modal ID
  if (!newsId) {
    newsId = document.getElementById("editNewsId").value;
  }

  if (!confirm("Are you sure you want to delete this news item?")) return;

  const res = await fetch("delete_news.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/x-www-form-urlencoded"
    },
    body: `id=${encodeURIComponent(newsId)}`
  });

  const result = await res.json();
  if (result.success) {
    alert("News deleted.");
    closeEditNewsModal?.(); // Only call if defined
    loadAdminNews();
  } else {
    alert("Delete failed: " + (result.error || "Unknown error"));
  }
}
function closeEditTrendingModal() {
  document.getElementById("editTrendingModal").style.display = "none";
}
// Updated function to open edit video modal (simplified)
function editVideo(videoId) {
  fetch(`get_videos.php?id=${videoId}`)
    .then(response => response.json())
    .then(data => {
      const item = Array.isArray(data) ? data[0] : data;
      
      if (!item) {
        alert("Video not found");
        return;
      }
      
      document.getElementById("editVideoId").value = item.id;
      document.getElementById("editVideoUrl").value = item.youtube_url;
      
      // Format the date for datetime-local input
      if (item.date_uploaded) {
        const date = new Date(item.date_uploaded);
        document.getElementById("editVideoDateTime").value = date.toISOString().slice(0, 16);
      }
      
      document.getElementById("editVideoModal").style.display = "block";
    })
    .catch(err => {
      console.error("Error loading video data:", err);
      alert("Error loading video data.");
    });
}

// Function to close edit video modal
function closeEditVideoModal() {
  document.getElementById("editVideoModal").style.display = "none";
}

// Handle edit video form submission (updated)
document.getElementById("editVideoForm").addEventListener("submit", async function (e) {
  e.preventDefault();

  const formData = new FormData(e.target);

  try {
    const res = await fetch("update_video.php", {
      method: "POST",
      body: formData
    });

    const result = await res.json();
    if (result.success) {
      alert("Video updated successfully! Title and description fetched from YouTube.");
      closeEditVideoModal();
      loadVideos(); // Refresh the video carousel
    } else {
      alert("Failed to update video: " + (result.error || "Unknown error"));
    }
  } catch (error) {
    console.error("Error updating video:", error);
    alert("Error updating video. Please try again.");
  }
});

// Function to delete video (unchanged)
async function deleteVideo(videoId) {
  if (!confirm("Are you sure you want to delete this video?")) return;

  const res = await fetch("delete_video.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/x-www-form-urlencoded"
    },
    body: `id=${encodeURIComponent(videoId)}`
  });

  const result = await res.json();
  if (result.success) {
    alert("Video deleted successfully!");
    loadVideos(); // Reload videos
  } else {
    alert("Delete failed: " + (result.error || "Unknown error"));
  }
}

// Footer JavaScript Functions

// Initialize footer when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeFooter();
});

function initializeFooter() {
    // Add hover animations to social links
    const socialLinks = document.querySelectorAll('.social-link');
    
    socialLinks.forEach(link => {
        link.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-3px) scale(1.05)';
        });
        
        link.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
    
    // Add click handlers for social media links
    setupSocialMediaLinks();
    
    // Add smooth scroll to top functionality
    addScrollToTopFeature();
}

function setupSocialMediaLinks() {
    const socialLinks = document.querySelectorAll('.social-link');
    
    socialLinks.forEach((link, index) => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Get the social media platform based on the icon
            const icon = this.querySelector('i');
            let platform = '';
            
            if (icon.classList.contains('fa-facebook-f')) {
                platform = 'Facebook';
            } else if (icon.classList.contains('fa-twitter')) {
                platform = 'Twitter';
            } else if (icon.classList.contains('fa-instagram')) {
                platform = 'Instagram';
            } else if (icon.classList.contains('fa-linkedin-in')) {
                platform = 'LinkedIn';
            } else if (icon.classList.contains('fa-youtube')) {
                platform = 'YouTube';
            }
            
            // For demo purposes, show alert. Replace with actual URLs
            alert(`Redirecting to ${platform} page...`);
            
            // Uncomment and replace with actual URLs:
            // window.open('https://facebook.com/your-page', '_blank');
        });
    });
}

function addScrollToTopFeature() {
    // Create scroll to top button
    const scrollButton = document.createElement('button');
    scrollButton.innerHTML = '<i class="fas fa-arrow-up"></i>';
    scrollButton.className = 'scroll-to-top';
    scrollButton.style.cssText = `
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 50px;
        height: 50px;
        background: linear-gradient(135deg, #0066cc, #0052a3);
        border: none;
        border-radius: 50%;
        color: white;
        font-size: 18px;
        cursor: pointer;
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s ease;
        z-index: 1000;
        box-shadow: 0 4px 15px rgba(0, 102, 204, 0.3);
    `;
    
    document.body.appendChild(scrollButton);
    
    // Show/hide scroll button based on scroll position
    window.addEventListener('scroll', function() {
        if (window.scrollY > 500) {
            scrollButton.style.opacity = '1';
            scrollButton.style.visibility = 'visible';
        } else {
            scrollButton.style.opacity = '0';
            scrollButton.style.visibility = 'hidden';
        }
    });
    
    // Smooth scroll to top
    scrollButton.addEventListener('click', function() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
    
    // Add hover effect
    scrollButton.addEventListener('mouseenter', function() {
        this.style.transform = 'scale(1.1)';
        this.style.boxShadow = '0 6px 20px rgba(0, 102, 204, 0.4)';
    });
    
    scrollButton.addEventListener('mouseleave', function() {
        this.style.transform = 'scale(1)';
        this.style.boxShadow = '0 4px 15px rgba(0, 102, 204, 0.3)';
    });
}

// Footer link handlers
function handleFooterNavigation(section) {
    switch(section) {
        case 'news':
            openModal();
            break;
        case 'match':
            openMatchModal();
            break;
        case 'trending':
            openTrendingModal();
            break;
        case 'video':
            openVideoModal();
            break;
        default:
            console.log('Unknown section:', section);
    }
}

// Add animation to footer elements on scroll
function animateFooterOnScroll() {
    const footer = document.querySelector('.admin-footer');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('footer-visible');
                animateFooterElements();
            }
        });
    }, {
        threshold: 0.1
    });
    
    if (footer) {
        observer.observe(footer);
    }
}

function animateFooterElements() {
    const footerSections = document.querySelectorAll('.footer-section');
    const socialLinks = document.querySelectorAll('.social-link');
    
    footerSections.forEach((section, index) => {
        setTimeout(() => {
            section.style.opacity = '1';
            section.style.transform = 'translateY(0)';
        }, index * 200);
    });
    
    socialLinks.forEach((link, index) => {
        setTimeout(() => {
            link.style.opacity = '1';
            link.style.transform = 'translateY(0) scale(1)';
        }, 600 + (index * 100));
    });
}

// Initialize footer animations
document.addEventListener('DOMContentLoaded', function() {
    // Set initial styles for animation
    const footerSections = document.querySelectorAll('.footer-section');
    const socialLinks = document.querySelectorAll('.social-link');
    
    footerSections.forEach(section => {
        section.style.opacity = '0';
        section.style.transform = 'translateY(30px)';
        section.style.transition = 'all 0.6s ease';
    });
    
    socialLinks.forEach(link => {
        link.style.opacity = '0';
        link.style.transform = 'translateY(20px) scale(0.8)';
        link.style.transition = 'all 0.4s ease';
    });
    
    // Start scroll animation observer
    animateFooterOnScroll();
});

// Social media URL configuration
const socialMediaUrls = {
    facebook: 'https://facebook.com/nrl',
    twitter: 'https://twitter.com/nrl',
    instagram: 'https://instagram.com/nrl',
    linkedin: 'https://linkedin.com/company/nrl',
    youtube: 'https://youtube.com/nrl'
};

// Update social media links with actual URLs
function updateSocialMediaLinks() {
    const socialLinks = document.querySelectorAll('.social-link');
    
    socialLinks.forEach(link => {
        const icon = link.querySelector('i');
        
        if (icon.classList.contains('fa-facebook-f')) {
            link.href = socialMediaUrls.facebook;
        } else if (icon.classList.contains('fa-twitter')) {
            link.href = socialMediaUrls.twitter;
        } else if (icon.classList.contains('fa-instagram')) {
            link.href = socialMediaUrls.instagram;
        } else if (icon.classList.contains('fa-linkedin-in')) {
            link.href = socialMediaUrls.linkedin;
        } else if (icon.classList.contains('fa-youtube')) {
            link.href = socialMediaUrls.youtube;
        }
        
        // Remove the click event listener and let the href handle navigation
        link.removeEventListener('click', function(e) {
            e.preventDefault();
        });
    });
}

// Call this function if you want to use actual URLs instead of alerts
// updateSocialMediaLinks();

// Footer utility functions
function getCurrentYear() {
    return new Date().getFullYear();
}

function updateCopyrightYear() {
    const copyrightText = document.querySelector('.footer-bottom-content p');
    if (copyrightText) {
        copyrightText.textContent = `© ${getCurrentYear()} NRL Admin Dashboard. All rights reserved.`;
    }
}

// Update copyright year on load
document.addEventListener('DOMContentLoaded', function() {
    updateCopyrightYear();
});

// Add responsive menu toggle for mobile footer links
function addMobileFooterToggle() {
    const footerSections = document.querySelectorAll('.footer-section');
    
    footerSections.forEach(section => {
        const heading = section.querySelector('h4');
        const links = section.querySelector('.footer-links');
        
        if (heading && links && window.innerWidth <= 768) {
            heading.style.cursor = 'pointer';
            heading.addEventListener('click', function() {
                const isHidden = links.style.display === 'none';
                links.style.display = isHidden ? 'block' : 'none';
                
                // Add arrow indicator
                const arrow = heading.querySelector('.arrow') || document.createElement('span');
                arrow.className = 'arrow';
                arrow.textContent = isHidden ? ' ▲' : ' ▼';
                if (!heading.querySelector('.arrow')) {
                    heading.appendChild(arrow);
                }
            });
        }
    });
}

// Initialize mobile features
window.addEventListener('resize', function() {
    if (window.innerWidth <= 768) {
        addMobileFooterToggle();
    }
});

// Add loading animation for footer
function addFooterLoadingAnimation() {
    const footer = document.querySelector('.admin-footer');
    if (footer) {
        footer.classList.add('footer-loading');
        
        setTimeout(() => {
            footer.classList.remove('footer-loading');
            footer.classList.add('footer-loaded');
        }, 500);
    }
}

// Initialize all footer features
document.addEventListener('DOMContentLoaded', function() {
    addFooterLoadingAnimation();
});